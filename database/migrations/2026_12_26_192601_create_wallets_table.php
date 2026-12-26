<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            // Exactly one owner in application logic: a user wallet has
            // user_id, a business wallet has business_id. A row with BOTH
            // null is the platform escrow wallet holding paid-but-not-yet
            // settled order funds.
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->foreignId('business_id')->nullable()->constrained('businesses');
            // At most one wallet per owner: NULLs never collide on unique
            // indexes, so the platform escrow row (both keys NULL) stays
            // insertable while user/business rows are deduplicated by the DB.
            $table->unique('user_id');
            $table->unique('business_id');
            $table->decimal('balance', 15, 2)->unsigned()->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
