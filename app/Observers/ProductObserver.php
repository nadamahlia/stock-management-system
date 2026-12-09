<?php

namespace App\Observers;

use App\Models\Product;

class ProductObserver
{
    public function created(Product $product): void
    {
        if (! $product->supportsVariants()) {
            return;
        }

        $product->variants()->create([
            'name' => 'Standard',
            'sku' => $product->sku,
            'color' => $product->color,
            'is_active' => $product->is_active ?? true,
            'is_default' => true,
        ]);

        if ($product->purchase_cost !== null || $product->selling_price !== null) {
            $product->priceHistories()->create([
                'user_id' => auth()->id(),
                'old_purchase_cost' => null,
                'new_purchase_cost' => $product->purchase_cost,
                'old_selling_price' => null,
                'new_selling_price' => $product->selling_price,
                'reason' => 'Création du produit',
            ]);
        }
    }

    public function updated(Product $product): void
    {
        if ($product->wasChanged(['purchase_cost', 'selling_price'])) {
            $product->priceHistories()->create([
                'user_id' => auth()->id(),
                'old_purchase_cost' => $product->getOriginal('purchase_cost'),
                'new_purchase_cost' => $product->purchase_cost,
                'old_selling_price' => $product->getOriginal('selling_price'),
                'new_selling_price' => $product->selling_price,
                'reason' => 'Mise à jour fiche produit',
            ]);
        }

        if (! $product->supportsVariants()) {
            return;
        }

        $defaultVariant = $product->defaultVariant()->first();

        // If a product changed from service to a stockable type, ensure it has a default variant.
        if ($defaultVariant === null) {
            $product->variants()->create([
                'name' => 'Standard',
                'sku' => $product->sku,
                'color' => $product->color,
                'is_active' => $product->is_active ?? true,
                'is_default' => true,
            ]);

            return;
        }

        // Keep the default variant's SKU synchronized with products.sku.
        if ($product->wasChanged('sku') && $defaultVariant->sku !== $product->sku) {
            $defaultVariant->forceFill(['sku' => $product->sku])->saveQuietly();
        }
    }
}
