<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Base ticket price of every format and day type, shared by all cinemas.
     */
    public function up(): void
    {
        Schema::create('ticket_prices', function (Blueprint $table): void {
            $table->id();
            $table->string('format', 10);
            $table->string('day_type', 10);
            $table->unsignedInteger('price');
            $table->timestamps();
            $table->unique(['format', 'day_type']);
        });

        $now = now();

        DB::table('ticket_prices')->insert([
            ['format' => '2D', 'day_type' => 'weekday', 'price' => 75000, 'created_at' => $now, 'updated_at' => $now],
            ['format' => '2D', 'day_type' => 'weekend', 'price' => 90000, 'created_at' => $now, 'updated_at' => $now],
            ['format' => '3D', 'day_type' => 'weekday', 'price' => 100000, 'created_at' => $now, 'updated_at' => $now],
            ['format' => '3D', 'day_type' => 'weekend', 'price' => 120000, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_prices');
    }
};
