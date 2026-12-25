<?php

use App\Models\User;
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
            $table->longText('desc')->nullable();
            $table->string('logo')->nullable();
            $table->foreignIdFor(User::class, "owner_id")->constrained("users", "id")->cascadeOnDelete();

            // Location
            $table->unsignedInteger('province_id');
            $table->unsignedInteger('city_id');
            $table->longText('full_address');
            $table->float('latitude');
            $table->float('longitude');
            $table->string('postal_code', 10);

            // Permit Docs
            $table->unsignedTinyInteger('permit_type')->nullable();
            $table->string('permit_path')->nullable();
            $table->unsignedTinyInteger('permit_status')->nullable();
            $table->text('permit_notes')->nullable();
            $table->jsonb('permit_snapshots')->nullable();

            // Operational Information
            $table->jsonb('opening_hours')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
