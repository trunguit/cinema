<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Page banners. Each belongs to a root category (one page of the site);
     * banners of the home page form a slider and each one links to a movie.
     */
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained('categories');
            $table->foreignId('movie_id')->nullable()->constrained('movies')->nullOnDelete();
            $table->string('image')->nullable();
            $table->boolean('status')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('banner_descriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_id')->constrained('banners')->cascadeOnDelete();
            $table->string('language_code', 10);
            $table->string('name');
            $table->text('desc_short')->nullable();
            $table->string('slug')->nullable()->unique();
            $table->timestamps();
            $table->unique(['record_id', 'language_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banner_descriptions');
        Schema::dropIfExists('banners');
    }
};
