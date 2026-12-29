<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Replaces the self-referencing wallet_id with an owner: a user for an individual wallet, or a business for a business wallet.
     */
    public function up(): void
    {
        Schema::table('wallet', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wallet_id');
            $table->foreignId('user_id')->nullable()->after('id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('type')->after('user_id');
            $table->unique('business_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wallet', function (Blueprint $table) {
            $table->dropUnique(['business_id']);
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('type');
            $table->foreignId('wallet_id')->nullable()->after('id')->constrained('wallet')->cascadeOnDelete();
        });
    }
};
