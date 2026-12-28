<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('address', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedTinyInteger('province_id');
            $table->unsignedTinyInteger('city_id');
            $table->longText('address');
            $table->float('longitude');
            $table->float('latitude');
            $table->string('phone',15);
            $table->string('postal_code',10);
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('address');
    }
};
