<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One seat of a booking. Code, type name and price are copied at booking time.
 */
class BookingSeat extends Model
{
    protected $fillable = ['booking_id', 'showtime_id', 'seat_id', 'seat_code', 'seat_type', 'price'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class);
    }
}
