<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Models\CommercialReturn;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ReturnController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(): Response
    {
        $returns = CommercialReturn::with(['warehouse', 'sale.customer', 'purchase.supplier', 'lines.product'])
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->paginate(15);

        return Inertia::render('Returns/Index', [
            'returns' => $returns,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Returns/Create', [
            'warehouses' => Warehouse::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::where('product_type', '!=', ProductType::Service->value)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'product_type', 'selling_price', 'purchase_cost']),
            'sales' => Sale::where('status', 'validated')->with('customer')->orderByDesc('id')->limit(50)->get(),
            'purchases' => Purchase::where('status', 'validated')->with('supplier')->orderByDesc('id')->limit(50)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(['customer_return', 'supplier_return'])],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'sale_id' => ['nullable', 'integer', 'exists:sales,id'],
            'purchase_id' => ['nullable', 'integer', 'exists:purchases,id'],
            'return_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);

        DB::transaction(function () use ($validated, $warehouse, $request) {
            $total = 0.0;
            $preparedLines = [];
            $products = Product::whereIn('id', collect($validated['lines'])->pluck('product_id')->unique())
                ->get()
                ->keyBy('id');

            foreach ($validated['lines'] as $line) {
                $qty = (float) $line['quantity'];
                $price = (float) $line['unit_price'];
                $lineTotal = round($qty * $price, 2);
                $total += $lineTotal;

                $preparedLines[] = [
                    'product_id' => $line['product_id'],
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'line_total' => $lineTotal,
                ];
            }

            $ref = 'RET-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -4));

            $ret = CommercialReturn::create([
                'reference' => $ref,
                'type' => $validated['type'],
                'sale_id' => $validated['type'] === 'customer_return' ? ($validated['sale_id'] ?? null) : null,
                'purchase_id' => $validated['type'] === 'supplier_return' ? ($validated['purchase_id'] ?? null) : null,
                'warehouse_id' => $warehouse->id,
                'user_id' => $request->user()->id,
                'return_date' => $validated['return_date'],
                'total_amount' => round($total, 2),
                'reason' => $validated['reason'] ?? null,
            ]);

            $ret->lines()->createMany($preparedLines);

            foreach ($preparedLines as $line) {
                $product = $products[$line['product_id']];
                if ($product->product_type === ProductType::Service) {
                    continue;
                }

                if ($validated['type'] === 'customer_return') {
                    $this->stockService->recordEntry(
                        warehouse: $warehouse,
                        product: $product,
                        quantity: (float) $line['quantity'],
                        user: $request->user(),
                        reference: $ref,
                        reason: $validated['reason'] ?? 'Retour client',
                    );
                } else {
                    $this->stockService->recordExit(
                        warehouse: $warehouse,
                        product: $product,
                        quantity: (float) $line['quantity'],
                        user: $request->user(),
                        allowNegative: false,
                        reference: $ref,
                        reason: $validated['reason'] ?? 'Retour fournisseur',
                    );
                }
            }
        });

        return redirect()->route('returns.index')
            ->with('success', 'Retour enregistré et stock régularisé.');
    }
}
