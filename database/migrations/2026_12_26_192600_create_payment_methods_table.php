<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->boolean('supports_topup')->default(true);
            $table->boolean('supports_withdrawal')->default(false);
            // App\Enums\FeeTypeEnum (int-backed): 1 flat | 2 percent.
            $table->unsignedTinyInteger('topup_fee_type')->default(1);
            $table->decimal('topup_fee_value', 15, 2)->unsigned()->default(0);
            $table->unsignedTinyInteger('withdrawal_fee_type')->default(1);
            $table->decimal('withdrawal_fee_value', 15, 2)->unsigned()->default(0);
            $table->decimal('min_topup', 15, 2)->unsigned()->nullable();
            $table->decimal('max_topup', 15, 2)->unsigned()->nullable();
            $table->decimal('min_withdrawal', 15, 2)->unsigned()->nullable();
            $table->decimal('max_withdrawal', 15, 2)->unsigned()->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
