<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class WarehouseController extends Controller
{
    public function index(): Response
    {
        $warehouses = Warehouse::withCount('balances')
            ->withSum('balances', 'quantity')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->paginate(15);

        return Inertia::render('Warehouses/Index', [
            'warehouses' => $warehouses,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Warehouses/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:warehouses,code'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $isDefault = (bool) ($validated['is_default'] ?? false)
            || ! Warehouse::exists();

        if ($isDefault) {
            Warehouse::query()->update(['is_default' => false]);
        }

        Warehouse::create([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'address' => $validated['address'] ?? null,
            'is_default' => $isDefault,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('warehouses.index')
            ->with('success', 'Entrepôt créé avec succès.');
    }

    public function edit(Warehouse $warehouse): Response
    {
        return Inertia::render('Warehouses/Edit', [
            'warehouse' => $warehouse,
        ]);
    }

    public function update(Request $request, Warehouse $warehouse): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('warehouses', 'code')->ignore($warehouse->id)],
            'address' => ['nullable', 'string', 'max:255'],
            'is_default' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $isDefault = (bool) ($validated['is_default'] ?? false);

        if ($isDefault) {
            Warehouse::where('id', '!=', $warehouse->id)->update(['is_default' => false]);
        }

        $warehouse->update([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'address' => $validated['address'] ?? null,
            'is_default' => $isDefault,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return redirect()->route('warehouses.index')
            ->with('success', 'Entrepôt mis à jour.');
    }

    public function destroy(Warehouse $warehouse): RedirectResponse
    {
        if ($warehouse->movements()->exists() || $warehouse->balances()->where('quantity', '!=', 0)->exists()) {
            return back()->withErrors([
                'delete' => 'Impossible de supprimer cet entrepôt : des mouvements ou soldes de stock y sont associés.',
            ]);
        }

        $warehouse->balances()->delete();
        $warehouse->delete();

        return redirect()->route('warehouses.index')
            ->with('success', 'Entrepôt supprimé.');
    }
}
