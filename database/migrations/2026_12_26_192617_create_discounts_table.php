<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->nullable()->constrained('businesses'); // null = platform-wide
            $table->string('name');
            $table->string('code')->nullable()->unique();
            // App\Enums\DiscountTypeEnum: 1 percent | 2 fixed.
            $table->unsignedTinyInteger('type');
            $table->decimal('value', 15, 2)->unsigned();
            $table->decimal('min_purchase', 15, 2)->unsigned()->default(0);
            $table->unsignedInteger('max_uses')->nullable(); // quota; null = unlimited
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['business_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discounts');
    }
};
