<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class UnitController extends Controller
{
    public function index()
    {
        $units = Unit::withCount('products')
            ->orderBy('name')
            ->paginate(15);

        return Inertia::render('Units/Index', [
            'units' => $units,
        ]);
    }

    public function create()
    {
        return Inertia::render('Units/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'symbol' => ['required', 'string', 'max:20', 'unique:units,symbol'],
            'allows_decimal' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        Unit::create([
            'name' => trim($validated['name']),
            'symbol' => trim($validated['symbol']),
            'allows_decimal' => $request->boolean('allows_decimal', false),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('units.index')
            ->with('success', 'Unité créée avec succès.');
    }

    public function edit(Unit $unit)
    {
        return Inertia::render('Units/Edit', [
            'unit' => $unit,
        ]);
    }

    public function update(Request $request, Unit $unit)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'symbol' => [
                'required',
                'string',
                'max:20',
                Rule::unique('units', 'symbol')->ignore($unit->id),
            ],
            'allows_decimal' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        $unit->update([
            'name' => trim($validated['name']),
            'symbol' => trim($validated['symbol']),
            'allows_decimal' => $request->boolean('allows_decimal', false),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('units.index')
            ->with('success', 'Unité mise à jour avec succès.');
    }

    public function destroy(Unit $unit)
    {
        if ($unit->products()->exists()) {
            return redirect()
                ->route('units.index')
                ->withErrors(['delete' => 'Impossible de supprimer une unité utilisée par des produits.']);
        }

        $unit->delete();

        return redirect()
            ->route('units.index')
            ->with('success', 'Unité supprimée avec succès.');
    }
}
