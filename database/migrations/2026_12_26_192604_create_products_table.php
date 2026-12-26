<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses');
            $table->foreignId('category_id')->constrained('categories');
            $table->string('name');
            $table->string('slug')->unique();
            // Required when has_variant is false (single sellable item, e.g.
            // front brake pads for Avanza); with variants the sellable code
            // lives on product_variants.sku and this may stay null or act as
            // a group/SPU code (e.g. "Shell Helix").
            $table->string('sku')->nullable();
            $table->boolean('has_variant')->default(false);
            $table->longText('description')->nullable();
            $table->decimal('price', 15, 2)->unsigned();
            $table->decimal('compare_at_price', 15, 2)->unsigned()->nullable();
            $table->unsignedInteger('stock')->default(0);
            // Authoritative only when has_variant is false; variant-backed
            // products sell per ProductVariant::stock.
            $table->unsignedInteger('weight')->nullable(); // grams, courier billing input
            $table->string('condition')->default('new'); // new | used
            $table->string('status')->default('draft'); // draft | active | archived
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['business_id', 'sku']);
            $table->index(['status', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
