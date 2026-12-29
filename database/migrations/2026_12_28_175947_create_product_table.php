<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product', function (Blueprint $table) {
            $table->id();
            $table->string('slug');
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->string('name');
            $table->string('sku')->nullable();
            $table->longText('desc');
            $table->integer('stock');
            $table->float('rating')->default(0);
            $table->integer('weight_kg');
            $table->string('image')->nullable();
            $table->unique(['business_id', 'slug']);
            $table->integer('price');
            $table->boolean('have_variant')->default(false);
            $table->string('variant_label')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product');
    }
};
