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
            $table->string('sku');
            $table->longText('description')->nullable();
            $table->decimal('price', 15, 2)->unsigned();
            $table->decimal('compare_at_price', 15, 2)->unsigned()->nullable();
            $table->unsignedInteger('stock')->default(0);
            // Stock is authoritative only for products WITHOUT variants;
            // once variants exist the sum of active variant stock rules.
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
