<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('wallet_transaction_id')->constrained('wallet_transactions')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('locale', 5);
            $table->unsignedTinyInteger('status')->default(1);
            $table->string('file_path')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->unique(['wallet_transaction_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_invoices');
    }
};
