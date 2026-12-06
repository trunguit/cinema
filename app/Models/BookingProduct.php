<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A snack line of a booking. Name and unit price are copied at payment time.
 */
class BookingProduct extends Model
{
    protected $fillable = ['booking_id', 'product_id', 'name', 'price', 'quantity'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'quantity' => 'integer'];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function lineTotal(): int
    {
        return $this->price * $this->quantity;
    }
}
