<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_shop_id')->constrained('order_shops')->cascadeOnDelete();
            // Kept nullable so product deletion/archiving never rewrites history.
            $table->foreignId('product_id')->nullable()->constrained('products');
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants');
            // Frozen product identity for receipts and dispute resolution.
            $table->string('product_name');
            $table->string('sku');
            $table->string('variant_label')->nullable();
            $table->jsonb('variant_attributes')->nullable(); // {"warna":"merah","ukuran":"L"}
            $table->decimal('unit_price', 15, 2)->unsigned();
            $table->unsignedInteger('quantity');
            $table->decimal('subtotal', 15, 2)->unsigned();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
