<?php

namespace App\Models;

use App\Models\Concerns\HasPublicCode;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Showtime extends Model
{
    use HasPublicCode;

    /** Minutes needed to clean a room after a screening, for every cinema. */
    public const int CLEANING_MINUTES = 20;

    public const int STATUS_DRAFT = 0;

    public const int STATUS_PUBLISHED = 1;

    /** @var array<int, string> */
    public const array STATUSES = [
        self::STATUS_DRAFT => 'Nháp',
        self::STATUS_PUBLISHED => 'Công bố',
    ];

    protected $fillable = [
        'movie_id',
        'room_id',
        'format',
        'starts_at',
        'ends_at',
        'price',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'price' => 'integer',
            'status' => 'integer',
        ];
    }

    public function bookingUrl(): string
    {
        return route('booking.seats', $this->code);
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class)->withTrashed();
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    /**
     * Showtimes of $roomId that share at least one minute with [$startsAt, $endsAt).
     */
    public function scopeOverlapping(Builder $query, int $roomId, \DateTimeInterface $startsAt, \DateTimeInterface $endsAt): Builder
    {
        return $query->where('room_id', $roomId)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);
    }

    /**
     * Showtimes starting on the day of $date.
     */
    public function scopeOnDate(Builder $query, CarbonInterface $date): Builder
    {
        return $query->whereBetween('starts_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()]);
    }

    /**
     * Showtimes in a room of $cinemaId (rooms in the trash included).
     */
    public function scopeInCinema(Builder $query, int $cinemaId): Builder
    {
        return $query->whereHas('room', fn (Builder $room): Builder => $room->where('cinema_id', $cinemaId));
    }

    public function scopeOfMovie(Builder $query, int $movieId): Builder
    {
        return $query->where('movie_id', $movieId);
    }

    /**
     * Published showtimes not started yet, in a visible room of a visible cinema: the ones a customer can buy.
     */
    public function scopeOnSale(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where('starts_at', '>', now())
            ->whereHas('room', fn (Builder $room): Builder => $room
                ->whereNull($room->qualifyColumn('deleted_at'))
                ->visible()
                ->whereHas('cinema', fn (Builder $cinema): Builder => $cinema->visible()));
    }

    public function hasStarted(): bool
    {
        return $this->starts_at->isPast();
    }
}
