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
        Schema::table('licensing_documents', function (Blueprint $table) {
            $table->string('type', 30)->after('path');
            $table->string('original_name')->nullable()->after('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('licensing_documents', function (Blueprint $table) {
            $table->dropColumn(['type', 'original_name']);
        });
    }
};
