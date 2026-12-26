<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('wallet_id')->constrained('wallets');
            // topup | withdrawal | purchase | refund | settlement
            $table->string('type');
            // Positive magnitude; direction follows the type:
            // purchase/withdrawal debit, topup/refund/settlement credit.
            $table->decimal('amount', 15, 2)->unsigned();
            $table->decimal('fee', 15, 2)->unsigned()->default(0);
            $table->decimal('balance_after', 15, 2)->unsigned();
            $table->string('status')->default('success'); // pending | success | failed
            // Optional origin document, e.g. an Order for purchase/settlement/refund.
            $table->nullableMorphs('reference');
            $table->foreignId('payment_method_id')->nullable()->constrained('payment_methods');
            // Frozen channel/destination snapshot: method name, fee type and
            // value, withdrawal account number/name.
            $table->jsonb('meta')->nullable();
            $table->timestamps();

            $table->index(['wallet_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
