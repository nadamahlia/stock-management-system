<?php

namespace App\Http\Controllers;

use App\DataTable\BulkActionRunner;
use App\DataTable\DataTable;
use App\DataTable\DataTableExporter;
use App\DataTable\Resources\ProductsTable;
use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Family;
use App\Models\Product;
use App\Models\SubFamily;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        // Filtering, sorting, pagination and aggregates are handled by the generic DataTable.
        $table = DataTable::make(new ProductsTable, $request);
        $products = $table->paginate();

        return Inertia::render('Products/Index', [
            'products' => $products,
            'table' => $table->meta($products),
            'aggregates' => $table->aggregates($products),
            'families' => Family::orderBy('name')->get(),
            'subFamilies' => SubFamily::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'productTypes' => ProductType::options(),

            'authUser' => $request->user()->only([
                'id',
                'name',
                'email',
                'role',
            ]),

            'can' => [
                'export' => $request->user()->can('export-products'),
            ],

            'filters' => (new ProductsTable)->staticFilterState($request),
        ]);
    }

    public function create(Request $request)
    {
        $this->ensureCanCreate($request);

        return Inertia::render('Products/Create', $this->catalogFormOptions());
    }

    public function store(Request $request)
    {
        $this->ensureCanCreate($request);

        $validated = $this->validateProduct($request);
        $validated['user_id'] = $request->user()->id;

        Product::create($validated);

        return redirect()->route('products.index');
    }

    public function edit(Request $request, Product $product)
    {
        $this->ensureCanManage($request, $product);

        $product->load([
            'variants' => fn ($query) => $query
                ->orderByDesc('is_default')
                ->orderBy('id'),
            'barcodes' => fn ($query) => $query
                ->orderByDesc('is_primary')
                ->orderBy('id'),
            'priceHistories' => fn ($query) => $query
                ->with('user')
                ->orderByDesc('id')
                ->limit(20),
        ]);

        return Inertia::render('Products/Edit', [
            'product' => $product,
            ...$this->catalogFormOptions($product),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $this->ensureCanManage($request, $product);

        $validated = $this->validateProduct($request, $product);

        $product->update($validated);

        return redirect()->route('products.index');
    }

    public function destroy(Request $request, Product $product)
    {
        $this->ensureCanManage($request, $product);

        $product->delete();

        return redirect()->route('products.index');
    }

    public function export(Request $request)
    {
        Gate::authorize('export-products');

        return DataTableExporter::download(new ProductsTable, $request);
    }

    public function selectionAggregates(Request $request)
    {
        $table = DataTable::make(new ProductsTable, $request);

        return response()->json([
            'selected' => $table->selectionAggregates($request),
        ]);
    }

    public function bulk(Request $request)
    {
        $user = $request->user();

        $report = BulkActionRunner::run(
            resource: new ProductsTable,
            request: $request,
            actions: [
                'activate' => static function (Model $row): ?string {
                    /** @var Product $row */
                    $row->update(['is_active' => true]);

                    return null;
                },
                'deactivate' => static function (Model $row): ?string {
                    /** @var Product $row */
                    $row->update(['is_active' => false]);

                    return null;
                },
                'delete' => static function (Model $row): ?string {
                    /** @var Product $row */
                    if ($row->orders()->exists()) {
                        return 'Ce produit est lié à une commande marketplace et ne peut pas être supprimé.';
                    }

                    $row->delete();

                    return null;
                },
            ],
            authorizeRow: fn (Model $row): bool => $row instanceof Product && $this->canManageProduct($user, $row),
            rowLabel: static fn (Model $row): string => (string) $row->getAttribute('name'),
        );

        if ($request->wantsJson() && ! $request->header('X-Inertia')) {
            return response()->json($report);
        }

        return redirect()->back()->with('bulkReport', $report);
    }

    /**
     * @return array<string, mixed>
     */
    private function catalogFormOptions(?Product $product = null): array
    {
        $brands = Brand::query()
            ->where('is_active', true)
            ->when($product?->brand_id, fn ($q, $brandId) => $q->orWhere('id', $brandId))
            ->orderBy('name')
            ->get();

        $units = Unit::query()
            ->where('is_active', true)
            ->when($product?->unit_id, fn ($q, $unitId) => $q->orWhere('id', $unitId))
            ->orderBy('name')
            ->get();

        return [
            'families' => Family::orderBy('name')->get(),
            'subFamilies' => SubFamily::orderBy('name')->get(),
            'brands' => $brands,
            'units' => $units,
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'productTypes' => ProductType::options(),
        ];
    }

    /**
     * Validate product payload and enforce family/subfamily and catalog constraints.
     *
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, ?Product $product = null): array
    {
        $familyId = $request->input('family_id');

        if ($request->has('sku')) {
            $trimmedSku = trim((string) $request->input('sku'));
            $request->merge(['sku' => $trimmedSku !== '' ? $trimmedSku : null]);
        }

        $defaultVariantId = $product?->defaultVariant()->value('id');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],

            'family_id' => [
                'required',
                'integer',
                'exists:families,id',
            ],

            'sub_family_id' => [
                'nullable',
                'integer',
                Rule::exists('sub_families', 'id')->where(function ($query) use ($familyId) {
                    if (is_numeric($familyId)) {
                        $query->where('family_id', (int) $familyId);
                    } else {
                        // Avoid casting invalid/empty family_id strings as bigint on PostgreSQL.
                        $query->whereRaw('1 = 0');
                    }
                }),
            ],

            'product_type' => [
                'sometimes',
                'required',
                Rule::enum(ProductType::class),
            ],

            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],

            'unit_id' => ['nullable', 'integer', 'exists:units,id'],

            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->ignore($product?->id),
                Rule::unique('product_variants', 'sku')->ignore($defaultVariantId),
            ],

            'model' => ['nullable', 'string', 'max:255'],

            'color' => ['nullable', 'string', 'max:100'],

            'purchase_cost' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'selling_price' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'min_stock' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'supplier_id' => [
                'nullable',
                'integer',
                'exists:suppliers,id',
            ],

            'image_link' => ['nullable', 'string'],

            'price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
            ],

            'description' => ['nullable', 'string', 'max:5000'],

            'status' => ['required', 'in:available,sold'],

            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (! isset($validated['product_type'])) {
            $validated['product_type'] = $product?->product_type?->value ?? ProductType::Simple->value;
        }

        if (isset($validated['sku'])) {
            $trimmedSku = trim((string) $validated['sku']);
            $validated['sku'] = $trimmedSku !== '' ? $trimmedSku : null;
        }

        $validated['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : ($product?->is_active ?? true);

        return $validated;
    }

    private function ensureCanCreate(Request $request): void
    {
        abort_unless(
            in_array($request->user()->role, ['admin', 'user'], true),
            403
        );
    }

    private function ensureCanManage(Request $request, Product $product): void
    {
        abort_unless($this->canManageProduct($request->user(), $product), 403);
    }

    private function canManageProduct(User $user, Product $product): bool
    {
        return $user->role === 'admin'
            || (
                $user->role === 'user'
                && (int) $product->user_id === (int) $user->id
            );
    }
}
