<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Manual wallet expenses are removed. Balance is deducted only by system flows.
 * Existing expense rows are deleted and their amount is returned to the wallet balance,
 * so the balance stays consistent with the remaining history.
 */
return new class extends Migration
{
    private const EXPENSE_TYPE = 3;

    public function up(): void
    {
        DB::transaction(function () {
            $expenses = DB::table('wallet_transactions')
                ->where('type', self::EXPENSE_TYPE)
                ->get(['id', 'wallet_id', 'amount']);

            foreach ($expenses as $expense) {
                DB::table('wallet')->where('id', $expense->wallet_id)->increment('balance', $expense->amount);
            }

            $ids = $expenses->pluck('id');
            DB::table('wallet_transaction_snapshots')->whereIn('wallet_transaction_id', $ids)->delete();
            DB::table('wallet_transactions')->whereIn('id', $ids)->delete();
        });
    }

    public function down(): void
    {
        // Expenses are not recreated: the feature was removed on purpose.
    }
};
