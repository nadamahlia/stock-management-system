<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\ProductLot;
use App\Models\ProductSerial;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StockMovementController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(Request $request): Response
    {
        $warehouseId = $request->input('warehouse_id');
        $productId = $request->input('product_id');
        $type = $request->input('type');

        $movementsQuery = StockMovement::with(['warehouse', 'targetWarehouse', 'product.unit', 'lot', 'serial', 'user'])
            ->when($warehouseId && is_numeric($warehouseId), fn ($q) => $q->where('warehouse_id', (int) $warehouseId))
            ->when($productId && is_numeric($productId), fn ($q) => $q->where('product_id', (int) $productId))
            ->when(in_array($type, ['entry', 'exit', 'adjustment', 'transfer_out', 'transfer_in', 'reserve', 'release'], true), fn ($q) => $q->where('type', $type))
            ->orderByDesc('id');

        $balancesQuery = StockBalance::with(['warehouse', 'product.unit'])
            ->when($warehouseId && is_numeric($warehouseId), fn ($q) => $q->where('warehouse_id', (int) $warehouseId))
            ->when($productId && is_numeric($productId), fn ($q) => $q->where('product_id', (int) $productId))
            ->orderByDesc('updated_at');

        return Inertia::render('Stock/Index', [
            'movements' => $movementsQuery->paginate(15)->withQueryString(),
            'balances' => $balancesQuery->limit(50)->get(),
            'warehouses' => Warehouse::orderByDesc('is_default')->orderBy('name')->get(),
            'products' => Product::where('product_type', '!=', ProductType::Service->value)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'product_type']),
            'filters' => [
                'warehouse_id' => $warehouseId ? (string) $warehouseId : '',
                'product_id' => $productId ? (string) $productId : '',
                'type' => is_string($type) ? $type : '',
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Stock/Create', [
            'warehouses' => Warehouse::where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('name')
                ->get(),
            'products' => Product::with('unit')
                ->where('product_type', '!=', ProductType::Service->value)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'product_type', 'unit_id', 'purchase_cost']),
            'inStockSerials' => ProductSerial::where('status', 'in_stock')
                ->orderBy('serial_number')
                ->get(['id', 'product_id', 'warehouse_id', 'serial_number', 'imei']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'operation' => ['required', Rule::in(['entry', 'exit', 'adjustment', 'transfer', 'reserve', 'release'])],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'target_warehouse_id' => ['nullable', 'required_if:operation,transfer', 'integer', 'exists:warehouses,id'],
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'numeric'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reference' => ['nullable', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:255'],
            'allow_negative' => ['sometimes', 'boolean'],
            'lot_number' => ['nullable', 'string', 'max:100'],
            'expiration_date' => ['nullable', 'date'],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'imei' => ['nullable', 'string', 'max:64'],
            'product_serial_id' => ['nullable', 'integer', 'exists:product_serials,id'],
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
        $product = Product::findOrFail($validated['product_id']);
        $quantity = (float) $validated['quantity'];
        $allowNegative = (bool) ($validated['allow_negative'] ?? false);
        $user = $request->user();

        match ($validated['operation']) {
            'entry' => $this->stockService->recordEntry(
                warehouse: $warehouse,
                product: $product,
                quantity: $quantity,
                user: $user,
                unitCost: isset($validated['unit_cost']) ? (float) $validated['unit_cost'] : null,
                reference: $validated['reference'] ?? null,
                reason: $validated['reason'] ?? null,
                lotNumber: $validated['lot_number'] ?? null,
                expirationDate: $validated['expiration_date'] ?? null,
                serialNumber: $validated['serial_number'] ?? null,
                imei: $validated['imei'] ?? null,
            ),
            'exit' => $this->stockService->recordExit(
                warehouse: $warehouse,
                product: $product,
                quantity: $quantity,
                user: $user,
                allowNegative: $allowNegative,
                reference: $validated['reference'] ?? null,
                reason: $validated['reason'] ?? null,
                serialId: isset($validated['product_serial_id']) ? (int) $validated['product_serial_id'] : null,
            ),
            'adjustment' => $this->stockService->recordAdjustment(
                warehouse: $warehouse,
                product: $product,
                newQuantity: $quantity,
                user: $user,
                allowNegative: $allowNegative,
                reference: $validated['reference'] ?? null,
                reason: $validated['reason'] ?? null,
            ),
            'transfer' => $this->stockService->recordTransfer(
                source: $warehouse,
                target: Warehouse::findOrFail($validated['target_warehouse_id']),
                product: $product,
                quantity: $quantity,
                user: $user,
                allowNegative: $allowNegative,
                reference: $validated['reference'] ?? null,
                reason: $validated['reason'] ?? null,
                serialId: isset($validated['product_serial_id']) ? (int) $validated['product_serial_id'] : null,
            ),
            'reserve' => $this->stockService->recordReservation(
                warehouse: $warehouse,
                product: $product,
                quantity: $quantity,
                user: $user,
                reference: $validated['reference'] ?? null,
                reason: $validated['reason'] ?? null,
            ),
            'release' => $this->stockService->recordRelease(
                warehouse: $warehouse,
                product: $product,
                quantity: $quantity,
                user: $user,
                reference: $validated['reference'] ?? null,
                reason: $validated['reason'] ?? null,
            ),
        };

        return redirect()->route('stock.index')
            ->with('success', 'Mouvement de stock enregistré.');
    }

    public function lots(Request $request): Response
    {
        $warehouseId = $request->input('warehouse_id');
        $expiryFilter = (string) $request->input('expiry', '');

        $lotsQuery = ProductLot::with(['warehouse', 'product.unit'])
            ->where('quantity', '>', 0)
            ->when($warehouseId && is_numeric($warehouseId), fn ($q) => $q->where('warehouse_id', (int) $warehouseId))
            ->when($expiryFilter === 'expiring_soon', function ($q) {
                $q->whereNotNull('expiration_date')
                    ->whereDate('expiration_date', '>=', now()->toDateString())
                    ->whereDate('expiration_date', '<=', now()->addDays(30)->toDateString());
            })
            ->when($expiryFilter === 'expired', function ($q) {
                $q->whereNotNull('expiration_date')
                    ->whereDate('expiration_date', '<', now()->toDateString());
            })
            ->orderByRaw('expiration_date asc nulls last')
            ->orderBy('id');

        return Inertia::render('Stock/Lots', [
            'lots' => $lotsQuery->paginate(20)->withQueryString(),
            'warehouses' => Warehouse::orderBy('name')->get(),
            'filters' => [
                'warehouse_id' => $warehouseId ? (string) $warehouseId : '',
                'expiry' => $expiryFilter,
            ],
        ]);
    }

    public function serials(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');
        $warehouseId = $request->input('warehouse_id');

        $serialsQuery = ProductSerial::with(['warehouse', 'product'])
            ->when($warehouseId && is_numeric($warehouseId), fn ($q) => $q->where('warehouse_id', (int) $warehouseId))
            ->when(in_array($status, ['in_stock', 'reserved', 'sold', 'damaged'], true), fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $driver = $q->getConnection()->getDriverName();
                $op = $driver === 'pgsql' ? 'ilike' : 'like';
                $q->where(function ($sub) use ($op, $search) {
                    $sub->where('serial_number', $op, "%{$search}%")
                        ->orWhere('imei', $op, "%{$search}%");
                });
            })
            ->orderByDesc('id');

        return Inertia::render('Stock/Serials', [
            'serials' => $serialsQuery->paginate(20)->withQueryString(),
            'warehouses' => Warehouse::orderBy('name')->get(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'warehouse_id' => $warehouseId ? (string) $warehouseId : '',
            ],
        ]);
    }
}
