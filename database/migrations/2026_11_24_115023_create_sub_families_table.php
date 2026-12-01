
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sub_families', function (Blueprint $table) {
            $table->id();

            $table->string('name');

            $table->foreignId('family_id')
                ->constrained('families')
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(['family_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sub_families');
    }
};
