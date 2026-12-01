<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnDelete();
            $table->string('name');
            $table->string('sku', 100)->nullable()->unique();
            $table->string('color', 100)->nullable();
            $table->string('size', 100)->nullable();
            $table->decimal('purchase_cost', 12, 2)->nullable();
            $table->decimal('selling_price', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('product_id');
        });

        // Enforce at most one non-deleted default variant per product (compatible PostgreSQL & SQLite).
        DB::statement(
            'CREATE UNIQUE INDEX product_variants_one_default_per_product ON product_variants (product_id) WHERE is_default = true AND deleted_at IS NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS product_variants_one_default_per_product');
        Schema::dropIfExists('product_variants');
    }
};
