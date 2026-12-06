<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seat_types', function (Blueprint $table): void {
            $table->id();
            $table->boolean('status')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('surcharge')->default(0);
            $table->integer('capacity')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('seat_type_descriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('record_id')->constrained('seat_types')->cascadeOnDelete();
            $table->string('language_code', 10);
            $table->string('name');
            $table->string('slug')->nullable()->unique();
            $table->timestamps();
            $table->unique(['record_id', 'language_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_type_descriptions');
        Schema::dropIfExists('seat_types');
    }
};
