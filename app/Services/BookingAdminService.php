<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\SepayTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Staff side of bookings: find them, see what was bought and paid, hand the
 * tickets over at the counter, and review bank transfers that paid nothing.
 */
class BookingAdminService
{
    public const int PER_PAGE = 20;

    /**
     * @param  array{keyword?: ?string, status?: ?string, date?: ?string}  $filters
     * @return LengthAwarePaginator<int, Booking>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Booking::query()
            ->with(['showtime.movie.descriptions', 'showtime.room.descriptions', 'showtime.room.cinema.descriptions', 'seats'])
            ->when(filled($filters['keyword'] ?? null), fn (Builder $query): Builder => $query->search($filters['keyword']))
            ->when(isset($filters['status']) && $filters['status'] !== '', fn (Builder $query): Builder => $query->where('status', (int) $filters['status']))
            ->when(filled($filters['date'] ?? null), fn (Builder $query): Builder => $query->showingOn($filters['date']))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    public function find(int $id): Booking
    {
        return Booking::query()
            ->with(['showtime.movie.descriptions', 'showtime.room.descriptions', 'showtime.room.cinema.descriptions', 'seats', 'products', 'sepayTransactions'])
            ->findOrFail($id);
    }

    /**
     * Mark the tickets of a paid booking as handed over, once.
     *
     * @return bool false when the booking is not paid or was already checked in
     */
    public function checkIn(Booking $booking): bool
    {
        return Booking::query()
            ->whereKey($booking->id)
            ->where('status', Booking::STATUS_PAID)
            ->whereNull('checked_in_at')
            ->update(['checked_in_at' => now()]) === 1;
    }

    /**
     * @return LengthAwarePaginator<int, SepayTransaction>
     */
    public function transactions(?string $status): LengthAwarePaginator
    {
        return SepayTransaction::query()
            ->with('booking')
            ->when(filled($status), fn (Builder $query): Builder => $query->where('status', $status))
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }
}
