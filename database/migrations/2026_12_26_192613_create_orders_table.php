<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique(); // human-facing, e.g. SR-261227-X7K2P9
            $table->foreignId('user_id')->constrained('users');
            // Recipient delivery address frozen at checkout.
            $table->jsonb('address_snapshot');
            // Money totals are frozen at checkout; later product edits never
            // mutate an existing order.
            $table->decimal('subtotal', 15, 2)->unsigned()->default(0);
            $table->decimal('shipping_total', 15, 2)->unsigned()->default(0);
            $table->decimal('discount_total', 15, 2)->unsigned()->default(0);
            $table->decimal('grand_total', 15, 2)->unsigned()->default(0);
            // Frozen list: [{discount_id, name, type, value, amount, scope_order_shop_id|null}]
            $table->jsonb('applied_discounts')->nullable();
            // App\Enums\OrderStatusEnum (int-backed):
            // 1 pending_payment | 2 paid | 3 processing | 4 delivered | 5 completed | 6 cancelled | 7 refunded.
            $table->unsignedTinyInteger('status')->default(1);
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
