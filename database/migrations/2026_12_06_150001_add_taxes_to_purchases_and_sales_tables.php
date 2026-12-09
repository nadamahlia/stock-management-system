<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->decimal('tax_amount', 14, 2)->default(0)->after('discount_amount');
        });

        Schema::table('purchase_lines', function (Blueprint $table) {
            $table->decimal('tax_rate', 5, 2)->default(0)->after('discount_amount');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('tax_rate');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('tax_amount', 14, 2)->default(0)->after('discount_amount');
        });

        Schema::table('sale_lines', function (Blueprint $table) {
            $table->decimal('tax_rate', 5, 2)->default(0)->after('discount_amount');
            $table->decimal('tax_amount', 12, 2)->default(0)->after('tax_rate');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', fn (Blueprint $t) => $t->dropColumn('tax_amount'));
        Schema::table('purchase_lines', fn (Blueprint $t) => $t->dropColumn(['tax_rate', 'tax_amount']));
        Schema::table('sales', fn (Blueprint $t) => $t->dropColumn('tax_amount'));
        Schema::table('sale_lines', fn (Blueprint $t) => $t->dropColumn(['tax_rate', 'tax_amount']));
    }
};
