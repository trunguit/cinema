<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bank transfer reported by the SePay webhook and what it did.
 */
class SepayTransaction extends Model
{
    /** The transfer paid its booking. */
    public const string STATUS_PROCESSED = 'processed';

    /** The transfer paid nothing (unknown code, wrong amount, late, already paid): kept for review or refund. */
    public const string STATUS_UNMATCHED = 'unmatched';

    protected $fillable = [
        'sepay_id',
        'gateway',
        'transaction_date',
        'account_number',
        'code',
        'transfer_type',
        'transfer_amount',
        'reference_code',
        'booking_id',
        'status',
        'success',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
            'transfer_amount' => 'integer',
            'success' => 'boolean',
            'payload' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
