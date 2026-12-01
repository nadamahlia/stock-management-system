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
    }

    public function updated(Product $product): void
    {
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
