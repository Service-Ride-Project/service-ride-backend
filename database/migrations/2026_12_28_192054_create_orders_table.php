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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('type');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('snapshot_user')->nullable();
            $table->foreignId('address_id')->nullable()->constrained('address')->nullOnDelete();
            $table->jsonb('snapshot_address')->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 15)->nullable();
            $table->unsignedTinyInteger('status')->default(1);
            $table->unsignedInteger('total_amount')->default(0);
            $table->timestamps();

            $table->index(['type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
