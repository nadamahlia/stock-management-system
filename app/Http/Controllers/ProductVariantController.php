<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProductVariantController extends Controller
{
    public function store(Request $request, Product $product): RedirectResponse
    {
        Gate::authorize('create', [ProductVariant::class, $product]);

        if (! $product->supportsVariants()) {
            return redirect()
                ->route('products.edit', $product)
                ->withErrors([
                    'variant' => 'Les produits de type service ne peuvent pas avoir de variantes.',
                ]);
        }

        $validated = $this->validateVariant($request, $product);
        $validated['product_id'] = $product->id;
        $validated['is_default'] = false;

        ProductVariant::create($validated);

        return redirect()
            ->route('products.edit', $product)
            ->with('success', 'Variante ajoutée avec succès.');
    }

    public function update(Request $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        abort_unless((int) $variant->product_id === (int) $product->id, 404);
        Gate::authorize('update', $variant);

        $validated = $this->validateVariant($request, $product, $variant);

        DB::transaction(function () use ($product, $variant, $validated) {
            $variant->update($validated);

            // Keep parent product SKU synchronized when editing the default variant.
            if ($variant->is_default && $product->sku !== $variant->sku) {
                $product->forceFill(['sku' => $variant->sku])->saveQuietly();
            }
        });

        return redirect()
            ->route('products.edit', $product)
            ->with('success', 'Variante mise à jour avec succès.');
    }

    public function destroy(Request $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        abort_unless((int) $variant->product_id === (int) $product->id, 404);
        Gate::authorize('delete', $variant);

        if ($variant->is_default) {
            return redirect()
                ->route('products.edit', $product)
                ->withErrors([
                    'variant' => 'La variante par défaut ne peut pas être supprimée.',
                ]);
        }

        if (! $variant->canBeDeleted()) {
            return redirect()
                ->route('products.edit', $product)
                ->withErrors([
                    'variant' => 'Cette variante est référencée et ne peut pas être supprimée.',
                ]);
        }

        $variant->delete();

        return redirect()
            ->route('products.edit', $product)
            ->with('success', 'Variante supprimée avec succès.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVariant(Request $request, Product $product, ?ProductVariant $variant = null): array
    {
        if ($request->has('sku')) {
            $trimmedSku = trim((string) $request->input('sku'));
            $request->merge(['sku' => $trimmedSku !== '' ? $trimmedSku : null]);
        }

        $productSkuUniqueRule = $variant?->is_default
            ? Rule::unique('products', 'sku')->ignore($product->id)
            : Rule::unique('products', 'sku');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('product_variants', 'sku')->ignore($variant?->id),
                $productSkuUniqueRule,
            ],
            'color' => ['nullable', 'string', 'max:100'],
            'size' => ['nullable', 'string', 'max:100'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'selling_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'name.required' => 'Le nom de la variante est obligatoire.',
            'sku.unique' => 'Ce SKU est déjà utilisé par un autre produit ou une autre variante.',
        ]);

        $validated['is_active'] = $request->has('is_active')
            ? $request->boolean('is_active')
            : ($variant?->is_active ?? true);

        return $validated;
    }
}
