<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('image_blob_id')->constrained()->restrictOnDelete();
            $table->string('original_name');
            $table->timestamps();
            $table->unique(['user_id', 'image_blob_id']);
            $table->index(['user_id', 'id']);
            $table->index('image_blob_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('images');
    }
};
