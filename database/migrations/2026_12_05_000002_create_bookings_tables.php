<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A booking holds seats of one showtime for 5 minutes while the customer
     * picks snacks and pays. `booking_seats` is unique per showtime and seat:
     * the database itself refuses to give one seat to two bookings. Rows of a
     * booking that expires or is cancelled are deleted to free the seats.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 10)->unique();
            $table->foreignId('showtime_id')->constrained();
            $table->unsignedTinyInteger('status')->default(0);
            $table->dateTime('expires_at');
            $table->unsignedInteger('seat_total')->default(0);
            $table->unsignedInteger('product_total')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'expires_at']);
        });

        Schema::create('booking_seats', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('showtime_id')->constrained();
            $table->foreignId('seat_id')->constrained();
            $table->string('seat_code', 10);
            $table->string('seat_type', 100);
            $table->unsignedInteger('price');
            $table->timestamps();
            $table->unique(['showtime_id', 'seat_id']);
        });

        Schema::create('booking_products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->unsignedSmallInteger('quantity');
            $table->timestamps();
            $table->unique(['booking_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_products');
        Schema::dropIfExists('booking_seats');
        Schema::dropIfExists('bookings');
    }
};
