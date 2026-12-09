<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('category', 40);
            $table->string('nature', 24)->default('actual_expense'); // actual_expense, estimated_loss
            $table->decimal('amount', 14, 2);
            $table->date('incurred_date');
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['nature', 'incurred_date']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_entries');
    }
};
