<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('logo')->nullable();
            $table->decimal('price_per_kg', 15, 2)->unsigned();
            $table->decimal('price_per_km', 15, 2)->unsigned();
            // Free rules are fixed by policy, not per courier: below 1 kg the
            // weight component is free, below 1 km the distance component is
            // free; each component independently.
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('couriers');
    }
};
