<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(): Response
    {
        $customers = Customer::withSum(['sales as total_sold' => fn ($q) => $q->where('status', 'validated')], 'total_amount')
            ->withSum(['sales as total_paid_on_sales' => fn ($q) => $q->where('status', 'validated')], 'paid_amount')
            ->orderBy('name')
            ->paginate(15);

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Customers/Create');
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

        Customer::create([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Client créé.');
    }

    public function show(Customer $customer): Response
    {
        $sales = $customer->sales()
            ->with('warehouse')
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->get();

        $payments = $customer->payments()
            ->with('sale')
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        $totalSold = (float) $sales->where('status', 'validated')->sum('total_amount');
        $totalPaid = (float) $payments->sum('amount');

        return Inertia::render('Customers/Show', [
            'customer' => $customer,
            'sales' => $sales,
            'payments' => $payments,
            'summary' => [
                'total_sold' => $totalSold,
                'total_paid' => $totalPaid,
                'balance_due' => round($totalSold - $totalPaid, 2),
            ],
        ]);
    }

    public function edit(Customer $customer): Response
    {
        return Inertia::render('Customers/Edit', [
            'customer' => $customer,
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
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

        $customer->update([
            ...$validated,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Client mis à jour.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->sales()->exists() || $customer->payments()->exists()) {
            return back()->withErrors([
                'delete' => 'Impossible de supprimer ce client : des ventes ou paiements y sont associés.',
            ]);
        }

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Client supprimé.');
    }
}
