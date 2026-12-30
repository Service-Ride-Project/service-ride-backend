<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('address', function (Blueprint $table) {
            $table->boolean('is_primary')->default(false);
            $table->uuid('uuid')->nullable();
        });

        DB::table('address')->whereNull('uuid')->orderBy('id')->each(function ($row) {
            DB::table('address')->where('id', $row->id)->update(['uuid' => (string) Str::uuid()]);
        });

        // The earliest address of each user becomes the primary one.
        DB::statement('UPDATE address SET is_primary = true WHERE id IN (SELECT MIN(id) FROM address GROUP BY user_id)');

        Schema::table('address', function (Blueprint $table) {
            $table->uuid('uuid')->nullable(false)->change();
            $table->unique('uuid');
            $table->index(['user_id', 'is_primary']);
        });
    }

    public function down(): void
    {
        Schema::table('address', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'is_primary']);
            $table->dropUnique(['uuid']);
            $table->dropColumn(['is_primary', 'uuid']);
        });
    }
};
