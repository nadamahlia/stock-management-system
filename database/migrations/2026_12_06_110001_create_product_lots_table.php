<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('lot_number', 100);
            $table->date('expiration_date')->nullable();
            $table->decimal('quantity', 14, 4)->default(0);
            $table->decimal('reserved_quantity', 14, 4)->default(0);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->timestamps();

            $table->unique(['warehouse_id', 'product_id', 'lot_number']);
            $table->index(['product_id', 'warehouse_id', 'expiration_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_lots');
    }
};
