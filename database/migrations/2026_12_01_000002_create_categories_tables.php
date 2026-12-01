<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('parent_id')->default(0)->index();
            $table->string('image')->nullable();
            $table->string('template')->nullable();
            $table->boolean('status')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('category_descriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_id')->constrained('categories')->cascadeOnDelete();
            $table->string('language_code', 10);
            $table->string('name');
            $table->string('tagline')->nullable();
            $table->string('desc_short')->nullable();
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
        Schema::dropIfExists('category_descriptions');
        Schema::dropIfExists('categories');
    }
};
