<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            // Null = platform-wide category, visible to every business; set = owned by that business.
            $table->foreignId('business_id')->nullable()->constrained('businesses');
            $table->string('name');
            $table->string('slug')->unique();
            $table->longText('description')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('categories');
            $table->index(['business_id', 'parent_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
