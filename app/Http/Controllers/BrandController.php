<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class BrandController extends Controller
{
    public function index()
    {
        $brands = Brand::withCount('products')
            ->orderBy('name')
            ->paginate(15);

        return Inertia::render('Brands/Index', [
            'brands' => $brands,
        ]);
    }

    public function create()
    {
        return Inertia::render('Brands/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:brands,name'],
            'is_active' => ['boolean'],
        ]);

        Brand::create([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('brands.index')
            ->with('success', 'Marque créée avec succès.');
    }

    public function edit(Brand $brand)
    {
        return Inertia::render('Brands/Edit', [
            'brand' => $brand,
        ]);
    }

    public function update(Request $request, Brand $brand)
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('brands', 'name')->ignore($brand->id),
            ],
            'is_active' => ['boolean'],
        ]);

        $brand->update([
            'name' => trim($validated['name']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('brands.index')
            ->with('success', 'Marque mise à jour avec succès.');
    }

    public function destroy(Brand $brand)
    {
        if ($brand->products()->exists()) {
            return redirect()
                ->route('brands.index')
                ->withErrors(['delete' => 'Impossible de supprimer une marque utilisée par des produits.']);
        }

        $brand->delete();

        return redirect()
            ->route('brands.index')
            ->with('success', 'Marque supprimée avec succès.');
    }
}
