<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_shop_id')->constrained('order_shops')->cascadeOnDelete();
            // Courier personnel are captured as text so staff turnover and
            // reassignments never alter past movements.
            $table->string('staff_name');
            $table->string('staff_phone')->nullable();
            // App\Enums\CourierHistoryStatusEnum (int-backed):
            // 1 pending | 2 picked_up | 3 in_transit | 4 delivered | 5 exception.
            $table->unsignedTinyInteger('status');
            $table->text('note')->nullable();
            $table->float('latitude');
            $table->float('longitude');
            $table->timestamps();

            $table->index(['order_shop_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_histories');
    }
};
