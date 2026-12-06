<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cinema_id')->constrained();
            $table->boolean('status')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('room_descriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_id')->constrained('rooms')->cascadeOnDelete();
            $table->string('language_code', 10);
            $table->string('name');
            $table->string('slug')->nullable()->unique();
            $table->timestamps();
            $table->unique(['record_id', 'language_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_descriptions');
        Schema::dropIfExists('rooms');
    }
};
