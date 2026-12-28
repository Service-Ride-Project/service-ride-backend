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
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->foreignId('payment_method_id')->nullable()->after('type')->constrained('payment_methods')->nullOnDelete();
            $table->jsonb('snapshot_payment_method')->nullable()->after('payment_method_id');
            $table->string('proof_file')->nullable()->after('description');
            $table->text('proof_message')->nullable()->after('proof_file');
            $table->unsignedTinyInteger('proof_status')->nullable()->after('proof_message');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wallet_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_method_id');
            $table->dropColumn(['snapshot_payment_method', 'proof_file', 'proof_message', 'proof_status']);
        });
    }
};
