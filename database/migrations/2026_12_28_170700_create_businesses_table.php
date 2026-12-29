<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description');

            $table->unsignedTinyInteger('province_id');
            $table->unsignedTinyInteger('city_id');
            $table->string('address');
            $table->float('latitude');
            $table->float('longitude');
            $table->string('postal_code', 10);

            $table->string('phone');
            $table->string('email');
            $table->string('website')->nullable();
            $table->unique(['phone', 'email']);

            $table->jsonb('operational_days')->nullable();
            $table->timestamp('licensing_approved_at')->nullable();
            $table->string('logo')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
