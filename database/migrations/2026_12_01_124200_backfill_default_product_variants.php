<?php

use App\Enums\ProductType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('products')
            ->where(function ($query) {
                $query->whereNull('product_type')
                    ->orWhere('product_type', '!=', ProductType::Service->value);
            })
            ->orderBy('id')
            ->chunkById(200, function ($products) use ($now) {
                $productIds = $products->pluck('id')->all();

                $existingDefaultProductIds = DB::table('product_variants')
                    ->whereIn('product_id', $productIds)
                    ->where('is_default', true)
                    ->whereNull('deleted_at')
                    ->pluck('product_id')
                    ->all();

                $existingLookup = array_flip($existingDefaultProductIds);
                $rowsToInsert = [];

                foreach ($products as $product) {
                    if (isset($existingLookup[$product->id])) {
                        continue;
                    }

                    $rowsToInsert[] = [
                        'product_id' => $product->id,
                        'name' => 'Standard',
                        'sku' => $product->sku,
                        'color' => $product->color,
                        'size' => null,
                        'purchase_cost' => null,
                        'selling_price' => null,
                        'is_active' => $product->is_active ?? true,
                        'is_default' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($rowsToInsert !== []) {
                    DB::table('product_variants')->insert($rowsToInsert);
                }
            });
    }

    public function down(): void
    {
        DB::table('product_variants')
            ->where('is_default', true)
            ->delete();
    }
};
