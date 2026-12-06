<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One screening of a movie in a room. `ends_at` already includes the
     * cleaning time, so two showtimes of a room never overlap on it.
     */
    public function up(): void
    {
        Schema::create('showtimes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('movie_id')->constrained();
            $table->foreignId('room_id')->constrained();
            $table->string('format', 10);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('price');
            $table->unsignedTinyInteger('status')->default(0);
            $table->timestamps();
            $table->index(['room_id', 'starts_at']);
            $table->index('starts_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showtimes');
    }
};
