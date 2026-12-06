<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('image')->nullable();
            $table->boolean('status')->default(true);
            $table->integer('price')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_descriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_id')->constrained('products')->cascadeOnDelete();
            $table->string('language_code', 10);
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('slug')->nullable()->unique();
            $table->timestamps();
            $table->unique(['record_id', 'language_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_descriptions');
        Schema::dropIfExists('products');
    }
};
