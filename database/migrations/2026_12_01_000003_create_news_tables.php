<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('category_id')->nullable()->index();
            $table->string('image')->nullable();
            $table->boolean('status')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('news_descriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_id')->constrained('news')->cascadeOnDelete();
            $table->string('language_code', 10);
            $table->string('name');
            $table->text('desc_short')->nullable();
            $table->longText('description')->nullable();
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
        Schema::dropIfExists('news_descriptions');
        Schema::dropIfExists('news');
    }
};
