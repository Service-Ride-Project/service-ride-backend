<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the tinyint region ids with region codes from the regions API.
     *
     * Codes are strings such as "11", "11.01" and "11.01.01", so an integer
     * column cannot store them. The name snapshot keeps the region names even
     * if the regions data changes later.
     */
    public function up(): void
    {
        Schema::table('address', function (Blueprint $table) {
            $table->dropColumn(['province_id', 'city_id']);
        });

        Schema::table('address', function (Blueprint $table) {
            $table->string('province_code', 2);
            $table->string('regency_code', 5);
            $table->string('district_code', 8);
            $table->jsonb('snapshot_region');
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['province_id', 'city_id']);
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->string('province_code', 2);
            $table->string('regency_code', 5);
            $table->string('district_code', 8);
            $table->jsonb('snapshot_region');
        });
    }

    public function down(): void
    {
        Schema::table('address', function (Blueprint $table) {
            $table->dropColumn(['province_code', 'regency_code', 'district_code', 'snapshot_region']);
        });

        Schema::table('address', function (Blueprint $table) {
            $table->unsignedTinyInteger('province_id');
            $table->unsignedTinyInteger('city_id');
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['province_code', 'regency_code', 'district_code', 'snapshot_region']);
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->unsignedTinyInteger('province_id');
            $table->unsignedTinyInteger('city_id');
        });
    }
};
