<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('product_type', 32)->default('simple')->after('sub_family_id');
            $table->foreignId('brand_id')
                ->nullable()
                ->after('product_type')
                ->constrained('brands')
                ->restrictOnDelete();
            $table->foreignId('unit_id')
                ->nullable()
                ->after('brand_id')
                ->constrained('units')
                ->restrictOnDelete();
            $table->string('sku', 100)->nullable()->unique()->after('unit_id');
            $table->string('model')->nullable()->after('sku');
            $table->string('color', 100)->nullable()->after('model');
            $table->decimal('purchase_cost', 12, 2)->nullable()->after('color');
            $table->decimal('selling_price', 12, 2)->nullable()->after('purchase_cost');
            $table->boolean('is_active')->default(true)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brand_id');
            $table->dropConstrainedForeignId('unit_id');
            $table->dropUnique(['sku']);
            $table->dropColumn([
                'product_type',
                'sku',
                'model',
                'color',
                'purchase_cost',
                'selling_price',
                'is_active',
            ]);
        });
    }
};
