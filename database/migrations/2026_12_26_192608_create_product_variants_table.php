<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('sku')->unique();
            $table->string('label')->nullable(); // display combo, e.g. "Merah / L"
            $table->decimal('price', 15, 2)->unsigned();
            // Authoritative stock once a variant is selected: buying a
            // variant checks THIS column, never products.stock.
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('weight')->nullable(); // grams; falls back to product weight
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
