<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('disk', 50);
            $table->string('path', 500);
            $table->string('original_name');
            $table->string('mime_type', 150)->index();
            $table->string('extension', 20);
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt')->nullable();
            $table->json('variants')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('original_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
