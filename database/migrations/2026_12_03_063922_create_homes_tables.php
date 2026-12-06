<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homes', function (Blueprint $table): void {
            $table->id();
            $table->string('image')->nullable();
            $table->string('template')->nullable();
            $table->boolean('status')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('home_descriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_id')->constrained('homes')->cascadeOnDelete();
            $table->string('language_code', 10);
            $table->string('name');
            $table->text('desc_short')->nullable();
            $table->longText('description')->nullable();
            $table->string('slug')->nullable()->unique();
            $table->timestamps();
            $table->unique(['record_id', 'language_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_descriptions');
        Schema::dropIfExists('homes');
    }
};
