<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('product_lot_id')
                ->nullable()
                ->after('product_id')
                ->constrained('product_lots')
                ->nullOnDelete();
            $table->foreignId('product_serial_id')
                ->nullable()
                ->after('product_lot_id')
                ->constrained('product_serials')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_serial_id');
            $table->dropConstrainedForeignId('product_lot_id');
        });
    }
};
