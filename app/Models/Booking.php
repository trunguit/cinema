<?php

namespace App\Models;

use App\Models\Concerns\HasPublicCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use HasPublicCode;

    /** How long chosen seats stay held while the customer pays. */
    public const int HOLD_MINUTES = 5;

    public const int STATUS_PENDING = 0;

    public const int STATUS_PAID = 1;

    public const int STATUS_CANCELLED = 2;

    /** Unpaid bookings are deleted this long after they were cancelled. */
    public const int PURGE_AFTER_MINUTES = 30;

    /** @var array<int, string> */
    public const array STATUSES = [
        self::STATUS_PENDING => 'Đang giữ ghế',
        self::STATUS_PAID => 'Đã thanh toán',
        self::STATUS_CANCELLED => 'Đã hủy',
    ];

    /** Prefix of the payment code in the transfer memo; set the same prefix in SePay (Cấu trúc mã thanh toán). */
    public const string PAYMENT_PREFIX = 'VE';

    protected $fillable = [
        'showtime_id',
        'status',
        'expires_at',
        'checkout_started_at',
        'customer_name',
        'customer_email',
        'customer_phone',
        'seat_total',
        'product_total',
        'total',
        'paid_at',
        'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'expires_at' => 'datetime',
            'checkout_started_at' => 'datetime',
            'paid_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'seat_total' => 'integer',
            'product_total' => 'integer',
            'total' => 'integer',
        ];
    }

    public function showtime(): BelongsTo
    {
        return $this->belongsTo(Showtime::class);
    }

    public function seats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(BookingProduct::class);
    }

    /**
     * Bookings whose seats are taken: paid, or still within their hold time.
     */
    public function scopeHoldingSeats(Builder $query): Builder
    {
        return $query->where(fn (Builder $query): Builder => $query
            ->where('status', self::STATUS_PAID)
            ->orWhere(fn (Builder $query): Builder => $query
                ->where('status', self::STATUS_PENDING)
                ->where('expires_at', '>', now())));
    }

    /**
     * Unpaid bookings whose hold time is over.
     */
    public function scopeStale(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED)
            ->where('updated_at', '<=', now()->subMinutes(self::PURGE_AFTER_MINUTES));
    }

    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)->where('expires_at', '<=', now());
    }

    /**
     * Code, name, email or phone of the customer contains $keyword.
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        $keyword = trim($keyword);
        $code = Booking::codeFromPayment($keyword) ?? strtolower($keyword);

        return $query->where(fn (Builder $query): Builder => $query
            ->where('code', $code)
            ->orWhere('customer_name', 'like', '%'.$keyword.'%')
            ->orWhere('customer_email', 'like', '%'.$keyword.'%')
            ->orWhere('customer_phone', 'like', '%'.$keyword.'%'));
    }

    /**
     * Bookings of showtimes that start on $date (Y-m-d).
     *
     * @param  Builder<Booking>  $query
     * @return Builder<Booking>
     */
    public function scopeShowingOn(Builder $query, string $date): Builder
    {
        return $query->whereHas('showtime', fn (Builder $query): Builder => $query->whereDate('starts_at', $date));
    }

    /**
     * Label for staff: a pending booking whose hold is over reads "Hết hạn" until it is released.
     */
    public function statusLabel(): string
    {
        if ($this->status === self::STATUS_PENDING && ! $this->isPending()) {
            return 'Hết hạn';
        }

        return self::STATUSES[$this->status] ?? '—';
    }

    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }

    public function sepayTransactions(): HasMany
    {
        return $this->hasMany(SepayTransaction::class);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING && $this->expires_at->isFuture();
    }

    /**
     * The customer chose the snacks and reached the payment step.
     */
    public function isAtCheckout(): bool
    {
        return $this->checkout_started_at !== null;
    }

    /**
     * Text the customer writes in the bank transfer, so the payment can be matched to the booking.
     * Prefix and code are glued together, the way SePay recognises a payment code.
     */
    public function transferContent(): string
    {
        return self::PAYMENT_PREFIX.strtoupper($this->code);
    }

    /**
     * The booking code inside a payment code SePay read from a memo ("VEABC123XYZ9" → "abc123xyz9").
     */
    public static function codeFromPayment(string $paymentCode): ?string
    {
        $paymentCode = strtolower(trim($paymentCode));
        $prefix = strtolower(self::PAYMENT_PREFIX);

        if (! str_starts_with($paymentCode, $prefix)) {
            return null;
        }

        $code = substr($paymentCode, strlen($prefix));

        return preg_match('/^[a-z0-9]{'.self::CODE_LENGTH.'}$/', $code) ? $code : null;
    }

    public function hasContact(): bool
    {
        return filled($this->customer_name) && filled($this->customer_email) && filled($this->customer_phone);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    public function secondsLeft(): int
    {
        return $this->isPending() ? (int) now()->diffInSeconds($this->expires_at) : 0;
    }
}
