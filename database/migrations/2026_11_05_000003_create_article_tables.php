<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('travel_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->string('slug');
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->text('excerpt');
            $table->string('category', 100);
            $table->string('topic', 100)->nullable();
            $table->string('destination')->nullable();
            $table->boolean('featured')->default(false);
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('status', 12)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->string('reading_time', 50)->nullable();
            $table->json('blocks')->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();

            $table->unique(['type', 'slug']);
            $table->index(['type', 'status']);
        });

        Schema::create('article_travel_category', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('travel_category_id')->constrained()->cascadeOnDelete();

            $table->primary(['article_id', 'travel_category_id']);
        });

        Schema::create('travel_photos', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('theme');
            $table->string('aspect', 10);
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('travel_photos');
        Schema::dropIfExists('article_travel_category');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('travel_categories');
    }
};
