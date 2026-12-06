<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movies', function (Blueprint $table): void {
            $table->id();
            $table->string('image')->nullable();
            $table->string('director')->nullable();
            $table->string('cast')->nullable();
            $table->string('genres')->nullable();
            $table->date('release_date')->nullable();
            $table->unsignedSmallInteger('duration')->nullable();
            $table->string('language', 100)->nullable();
            $table->string('rating', 10)->nullable();
            $table->string('trailer_url')->nullable();
            $table->boolean('status')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('movie_descriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_id')->constrained('movies')->cascadeOnDelete();
            $table->string('language_code', 10);
            $table->string('name');
            $table->text('desc_short')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->text('meta_keyword')->nullable();
            $table->string('meta_robots')->nullable();
            $table->string('slug')->nullable()->unique();
            $table->timestamps();
            $table->unique(['record_id', 'language_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movie_descriptions');
        Schema::dropIfExists('movies');
    }
};
