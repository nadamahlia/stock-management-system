<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(): Response
    {
        $purchases = Purchase::with(['supplier', 'warehouse'])
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate(15);

        return Inertia::render('Purchases/Index', [
            'purchases' => $purchases,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Purchases/Create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'warehouses' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'products' => Product::with('unit')->orderBy('name')->get(['id', 'name', 'sku', 'product_type', 'purchase_cost', 'unit_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', 'exists:suppliers,id'],
            'warehouse_id' => ['required', 'integer', 'exists:warehouses,id'],
            'purchase_date' => ['required', 'date'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'additional_costs' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'lines.*.quantity' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'lines.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.lot_number' => ['nullable', 'string', 'max:100'],
            'lines.*.expiration_date' => ['nullable', 'date'],
            'lines.*.serial_number' => ['nullable', 'string', 'max:120'],
            'lines.*.imei' => ['nullable', 'string', 'max:64'],
        ]);

        $purchase = DB::transaction(function () use ($validated, $request) {
            $subtotal = 0.0;
            $taxTotal = 0.0;
            $preparedLines = [];

            foreach ($validated['lines'] as $line) {
                $qty = (float) $line['quantity'];
                $cost = (float) $line['unit_cost'];
                $lineDiscount = (float) ($line['discount_amount'] ?? 0);
                $net = max(0, round(($qty * $cost) - $lineDiscount, 2));
                $taxRate = (float) ($line['tax_rate'] ?? 0);
                $taxAmount = round($net * ($taxRate / 100), 2);
                $lineTotal = round($net + $taxAmount, 2);

                $subtotal += $net;
                $taxTotal += $taxAmount;

                $preparedLines[] = [
                    'product_id' => $line['product_id'],
                    'quantity' => $qty,
                    'unit_cost' => $cost,
                    'discount_amount' => $lineDiscount,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $taxAmount,
                    'line_total' => $lineTotal,
                    'lot_number' => $line['lot_number'] ?? null,
                    'expiration_date' => $line['expiration_date'] ?? null,
                    'serial_number' => $line['serial_number'] ?? null,
                    'imei' => $line['imei'] ?? null,
                ];
            }

            $docDiscount = (float) ($validated['discount_amount'] ?? 0);
            $additionalCosts = (float) ($validated['additional_costs'] ?? 0);
            $total = max(0, round($subtotal - $docDiscount + $taxTotal + $additionalCosts, 2));

            $purchase = Purchase::create([
                'reference' => 'ACH-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -4)),
                'supplier_id' => $validated['supplier_id'],
                'warehouse_id' => $validated['warehouse_id'],
                'user_id' => $request->user()->id,
                'status' => 'draft',
                'purchase_date' => $validated['purchase_date'],
                'subtotal' => round($subtotal, 2),
                'discount_amount' => $docDiscount,
                'tax_amount' => round($taxTotal, 2),
                'additional_costs' => $additionalCosts,
                'total_amount' => $total,
                'paid_amount' => 0,
                'notes' => $validated['notes'] ?? null,
            ]);

            $purchase->lines()->createMany($preparedLines);

            return $purchase;
        });

        return redirect()->route('purchases.show', $purchase)
            ->with('success', 'Bon d\'achat créé en brouillon (le stock reste inchangé avant validation).');
    }

    public function show(Purchase $purchase): Response
    {
        $purchase->load(['supplier', 'warehouse', 'user', 'lines.product.unit', 'payments']);

        return Inertia::render('Purchases/Show', [
            'purchase' => $purchase,
        ]);
    }

    public function validatePurchase(Request $request, Purchase $purchase): RedirectResponse
    {
        if ($purchase->status !== 'draft') {
            return back()->withErrors([
                'status' => 'Seul un achat en brouillon peut être validé.',
            ]);
        }

        $purchase->load(['warehouse', 'lines.product']);

        DB::transaction(function () use ($purchase, $request) {
            foreach ($purchase->lines as $line) {
                if ($line->product->product_type === ProductType::Service) {
                    continue;
                }

                $this->stockService->recordEntry(
                    warehouse: $purchase->warehouse,
                    product: $line->product,
                    quantity: (float) $line->quantity,
                    user: $request->user(),
                    unitCost: (float) $line->unit_cost,
                    reference: $purchase->reference,
                    reason: "Réception achat {$purchase->reference}",
                    lotNumber: $line->lot_number,
                    expirationDate: $line->expiration_date?->format('Y-m-d'),
                    serialNumber: $line->serial_number,
                    imei: $line->imei,
                );
            }

            $purchase->update([
                'status' => 'validated',
                'validated_at' => now(),
            ]);
        });

        return back()->with('success', 'Achat validé et stock mis à jour.');
    }

    public function addPayment(Request $request, Purchase $purchase): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'method' => ['required', Rule::in(['cash', 'bank_transfer', 'check', 'other'])],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $purchase, $request) {
            SupplierPayment::create([
                'supplier_id' => $purchase->supplier_id,
                'purchase_id' => $purchase->id,
                'user_id' => $request->user()->id,
                'amount' => $validated['amount'],
                'payment_date' => $validated['payment_date'],
                'method' => $validated['method'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $purchase->update([
                'paid_amount' => round((float) $purchase->paid_amount + (float) $validated['amount'], 2),
            ]);
        });

        return back()->with('success', 'Paiement fournisseur enregistré.');
    }

    public function cancelPurchase(Request $request, Purchase $purchase): RedirectResponse
    {
        if ($purchase->status === 'cancelled') {
            return back()->withErrors(['status' => 'Cet achat est déjà annulé.']);
        }

        $purchase->load(['warehouse', 'lines.product']);

        DB::transaction(function () use ($purchase, $request) {
            if ($purchase->status === 'validated') {
                foreach ($purchase->lines as $line) {
                    if ($line->product->product_type === ProductType::Service) {
                        continue;
                    }

                    $this->stockService->recordExit(
                        warehouse: $purchase->warehouse,
                        product: $line->product,
                        quantity: (float) $line->quantity,
                        user: $request->user(),
                        allowNegative: false,
                        reference: $purchase->reference,
                        reason: "Annulation achat {$purchase->reference}",
                    );
                }
            }

            $purchase->update(['status' => 'cancelled']);
        });

        return back()->with('success', 'Achat annulé et stock régularisé.');
    }
}
