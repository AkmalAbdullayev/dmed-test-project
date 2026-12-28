<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('image_blobs', function (Blueprint $table): void {
            $table->id();
            $table->char('hash', 64)->unique();
            $table->string('disk');
            $table->string('path');
            $table->string('mime_type', 32);
            $table->unsignedInteger('original_size');
            $table->unsignedInteger('size');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->index(['processed_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('image_blobs');
    }
};
