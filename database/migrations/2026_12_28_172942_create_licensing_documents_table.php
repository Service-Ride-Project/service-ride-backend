<?php

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('licensing_documents', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('path');
            $table->enum('status',['approved','rejected','pending'])->default('pending');
            $table->longText('message_rejected');
            $table->foreignIdFor(Business::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(User::class,'admin_id')->nullable()->constrained('users','id')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licensing_documents');
    }
};
