<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_shops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('business_id')->constrained('businesses');
            // Per-shop snapshots: one order spans N shops, each shipped and
            // priced independently; courier count equals shop count.
            $table->string('business_name');
            $table->jsonb('business_location'); // store address + coordinates at order time
            $table->foreignId('courier_id')->nullable()->constrained('couriers');
            $table->jsonb('courier_snapshot')->nullable(); // name, logo, rates at order time
            $table->unsignedInteger('shipping_weight')->default(0); // total grams
            $table->decimal('shipping_distance', 8, 2)->unsigned()->default(0); // km
            $table->decimal('shipping_cost', 15, 2)->unsigned()->default(0);
            $table->jsonb('shipping_breakdown')->nullable(); // kg_part, km_part, free flags
            // App\Enums\OrderShopStatusEnum: 1 pending | 2 packed | 3 shipped | 4 delivered.
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamps();

            $table->index(['order_id', 'business_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_shops');
    }
};
