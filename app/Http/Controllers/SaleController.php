<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Models\Customer;
use App\Models\CustomerPayment;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Sale;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SaleController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(): Response
    {
        $sales = Sale::with(['customer', 'warehouse'])
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->paginate(15);

        return Inertia::render('Sales/Index', [
            'sales' => $sales,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Sales/Create', [
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'warehouses' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'products' => Product::with('unit')->orderBy('name')->get(['id', 'name', 'sku', 'product_type', 'selling_price', 'price', 'purchase_cost', 'unit_id']),
            'inStockSerials' => ProductSerial::where('status', 'in_stock')
                ->orderBy('serial_number')
                ->get(['id', 'product_id', 'warehouse_id', 'serial_number', 'imei']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'sale_date' => ['required', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'lines.*.product_serial_id' => ['nullable', 'integer', 'exists:product_serials,id'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $sale = DB::transaction(function () use ($validated, $request) {
            $subtotal = 0.0;
            $taxTotal = 0.0;
            $preparedLines = [];
            $productIds = collect($validated['lines'])->pluck('product_id')->unique();
            $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

            foreach ($validated['lines'] as $line) {
                $product = $products[$line['product_id']];
                $qty = (float) $line['quantity'];
                $price = (float) $line['unit_price'];
                $lineDiscount = (float) ($line['discount_amount'] ?? 0);
                $net = max(0, round(($qty * $price) - $lineDiscount, 2));
                $taxRate = (float) ($line['tax_rate'] ?? 0);
                $taxAmount = round($net * ($taxRate / 100), 2);
                $lineTotal = round($net + $taxAmount, 2);

                $subtotal += $net;
                $taxTotal += $taxAmount;

                $preparedLines[] = [
                    'product_id' => $product->id,
                    'product_serial_id' => $line['product_serial_id'] ?? null,
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'unit_cost' => $product->purchase_cost,
                    'discount_amount' => $lineDiscount,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'line_total' => $lineTotal,
                ];
            }

            $docDiscount = (float) ($validated['discount_amount'] ?? 0);
            $total = max(0, round($subtotal - $docDiscount + $taxTotal, 2));

            $sale = Sale::create([
                'reference' => 'VTE-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -4)),
                'customer_id' => $validated['customer_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => $request->user()->id,
                'status' => 'draft',
                'sale_date' => $validated['sale_date'],
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $docDiscount,
                'tax_amount' => round($taxTotal, 2),
                'total_amount' => $total,
                'paid_amount' => 0,
                'notes' => $validated['notes'] ?? null,
            ]);

            $sale->lines()->createMany($preparedLines);

            return $sale;
        });

        return redirect()->route('sales.show', $sale)
            ->with('success', 'Vente créée en brouillon (le stock reste inchangé avant validation).');
    }

    public function show(Sale $sale): Response
    {
        $sale->load(['customer', 'warehouse', 'user', 'lines.product.unit', 'lines.serial', 'payments']);

        return Inertia::render('Sales/Show', [
            'sale' => $sale,
        ]);
    }

    public function validateSale(Request $request, Sale $sale): RedirectResponse
    {
        if ($sale->status !== 'draft') {
            return back()->withErrors([
                'status' => 'Seule une vente en brouillon peut être validée.',
            ]);
        }

        $sale->load(['warehouse', 'lines.product']);

        DB::transaction(function () use ($sale, $request) {
            foreach ($sale->lines as $line) {
                if ($line->product->product_type === ProductType::Service) {
                    // Services never deduct physical stock
                    continue;
                }

                $this->stockService->recordExit(
                    warehouse: $sale->warehouse,
                    product: $line->product,
                    quantity: (float) $line->quantity,
                    user: $request->user(),
                    allowNegative: false,
                    reference: $sale->reference,
                    reason: "Sortie vente {$sale->reference}",
                    serialId: $line->product_serial_id ? (int) $line->product_serial_id : null,
                );
            }

            $sale->update([
                'status' => 'validated',
                'validated_at' => now(),
            ]);
        });

        return back()->with('success', 'Vente validée et stock déduit.');
    }

    public function addPayment(Request $request, Sale $sale): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'method' => ['required', Rule::in(['cash', 'bank_transfer', 'check', 'other'])],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $sale, $request) {
            CustomerPayment::create([
                'customer_id' => $sale->customer_id,
                'sale_id' => $sale->id,
                'user_id' => $request->user()->id,
                'amount' => $validated['amount'],
                'payment_date' => $validated['payment_date'],
                'method' => $validated['method'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $sale->update([
                'paid_amount' => round((float) $sale->paid_amount + (float) $validated['amount'], 2),
            ]);
        });

        return back()->with('success', 'Paiement client enregistré.');
    }

    public function cancelSale(Request $request, Sale $sale): RedirectResponse
    {
        if ($sale->status === 'cancelled') {
            return back()->withErrors(['status' => 'Cette vente est déjà annulée.']);
        }

        $sale->load(['warehouse', 'lines.product', 'lines.serial']);

        DB::transaction(function () use ($sale, $request) {
            if ($sale->status === 'validated') {
                foreach ($sale->lines as $line) {
                    if ($line->product->product_type === ProductType::Service) {
                        continue;
                    }

                    if ($line->product->product_type === ProductType::Serialized && $line->serial) {
                        $line->serial->update([
                            'status' => 'in_stock',
                            'warehouse_id' => $sale->warehouse_id,
                        ]);
                        // Restore warehouse balance directly
                        $balance = \App\Models\StockBalance::firstOrCreate(
                            ['warehouse_id' => $sale->warehouse_id, 'product_id' => $line->product_id],
                            ['quantity' => 0, 'reserved_quantity' => 0]
                        );
                        $before = (float) $balance->quantity;
                        $after = round($before + 1, 4);
                        $balance->update(['quantity' => $after]);

                        \App\Models\StockMovement::create([
                            'warehouse_id' => $sale->warehouse_id,
                            'product_id' => $line->product_id,
                            'product_serial_id' => $line->serial->id,
                            'user_id' => $request->user()->id,
                            'type' => 'entry',
                            'quantity' => 1,
                            'quantity_before' => $before,
                            'quantity_after' => $after,
                            'reference' => $sale->reference,
                            'reason' => "Annulation vente {$sale->reference}",
                        ]);

                        continue;
                    }

                    $this->stockService->recordEntry(
                        warehouse: $sale->warehouse,
                        product: $line->product,
                        quantity: (float) $line->quantity,
                        user: $request->user(),
                        unitCost: $line->unit_cost ? (float) $line->unit_cost : null,
                        reference: $sale->reference,
                        reason: "Annulation vente {$sale->reference}",
                    );
                }
            }

            $sale->update(['status' => 'cancelled']);
        });

        return back()->with('success', 'Vente annulée et stock restauré.');
    }
}
