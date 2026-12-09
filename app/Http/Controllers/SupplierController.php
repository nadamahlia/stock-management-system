<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupplierController extends Controller
{
    public function index(): Response
    {
        $suppliers = Supplier::withSum(['purchases as total_purchased' => fn ($q) => $q->where('status', 'validated')], 'total_amount')
            ->withSum(['purchases as total_paid_on_purchases' => fn ($q) => $q->where('status', 'validated')], 'paid_amount')
            ->orderBy('name')
            ->paginate(15);

        return Inertia::render('Suppliers/Index', [
            'suppliers' => $suppliers,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Suppliers/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'tax_id' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        Supplier::create([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'Fournisseur créé.');
    }

    public function show(Supplier $supplier): Response
    {
        $purchases = $supplier->purchases()
            ->with('warehouse')
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->get();

        $payments = $supplier->payments()
            ->with('purchase')
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        $totalPurchased = (float) $purchases->where('status', 'validated')->sum('total_amount');
        $totalPaid = (float) $payments->sum('amount');

        return Inertia::render('Suppliers/Show', [
            'supplier' => $supplier,
            'purchases' => $purchases,
            'payments' => $payments,
            'summary' => [
                'total_purchased' => $totalPurchased,
                'total_paid' => $totalPaid,
                'balance_due' => round($totalPurchased - $totalPaid, 2),
            ],
        ]);
    }

    public function edit(Supplier $supplier): Response
    {
        return Inertia::render('Suppliers/Edit', [
            'supplier' => $supplier,
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'tax_id' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $supplier->update([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'Fournisseur mis à jour.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists() || $supplier->payments()->exists()) {
            return back()->withErrors([
                'delete' => 'Impossible de supprimer ce fournisseur : des achats ou paiements y sont associés.',
            ]);
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')
            ->with('success', 'Fournisseur supprimé.');
    }
}
