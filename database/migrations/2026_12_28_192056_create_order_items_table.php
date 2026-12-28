<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_business_id')->constrained('order_businesses')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('product')->nullOnDelete();
            $table->jsonb('snapshot_product');
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variant')->nullOnDelete();
            $table->jsonb('snapshot_product_variant')->nullable();
            $table->string('product_name');
            $table->string('variant_name')->nullable();
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
