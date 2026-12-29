<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * withdrawal_banks_id pointed at the wallet table; it must point at withdrawal_banks.
     */
    public function up(): void
    {
        Schema::table('user_withdrawals', function (Blueprint $table) {
            $table->dropForeign(['withdrawal_banks_id']);
            $table->foreign('withdrawal_banks_id')->references('id')->on('withdrawal_banks');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_withdrawals', function (Blueprint $table) {
            $table->dropForeign(['withdrawal_banks_id']);
            $table->foreign('withdrawal_banks_id')->references('id')->on('wallet');
        });
    }
};
