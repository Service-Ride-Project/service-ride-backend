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
        Schema::create('UploadList', function (Blueprint $table) {
            $table->id();
            // App\Enums\UploadKindEnum (int-backed): 1 order_invoice | 2 product_image.
            $table->unsignedTinyInteger('kind');
            $table->string('disk', 50);
            $table->string('path', 500);
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            // The record the file belongs to (an order, a product image), when there is one.
            $table->nullableMorphs('uploadable');
            $table->timestamps();

            $table->unique(['disk', 'path']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('UploadList');
    }
};
