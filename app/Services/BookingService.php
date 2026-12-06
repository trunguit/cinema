<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Product;
use App\Models\Seat;
use App\Models\Showtime;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Customer side of a booking: the seat plan of a showtime, holding seats for
 * Booking::HOLD_MINUTES, snacks, the QR payment step and cancellation.
 *
 * Two customers can click the same seat at the same moment. Holding seats
 * locks the showtime row, so holds of one showtime run one after the other,
 * and `booking_seats` is unique per (showtime, seat), so the database refuses
 * a second hold of a seat even if the lock were missed.
 */
class BookingService
{
    /** Most seats one customer can pick for one showtime. */
    public const int MAX_SEATS = 8;

    /** Most items of one snack in a booking. */
    public const int MAX_PRODUCT_QUANTITY = 10;

    /** Session key of the booking codes this visitor made. */
    private const string SESSION_KEY = 'booking_codes';

    public function __construct(private UrlService $urls, private FilemanagerService $files) {}

    /**
     * The showtime if a customer can still buy it, with what the seat page shows.
     */
    public function findOnSale(string $code): ?Showtime
    {
        return Showtime::query()
            ->onSale()
            ->with(['movie.descriptions', 'room.descriptions', 'room.cinema.descriptions'])
            ->where('code', $code)
            ->first();
    }

    /**
     * Seats of the showtime's room, as blocks of consecutive rows of one seat type
     * (front row first). A seat costs the showtime price plus its type's surcharge;
     * `taken` seats are paid or held by another booking.
     *
     * @return list<array{
     *     type: string, price: int, vip: bool,
     *     rows: list<array{label: string, seats: list<array{id: int, code: string, active: bool, taken: bool}>}>
     * }>
     */
    public function seatPlan(Showtime $showtime): array
    {
        /** @var Collection<int, Seat> $seats */
        $seats = $showtime->room->seats()
            ->with('seatType.descriptions')
            ->orderByRaw('LENGTH(row_label)')
            ->orderBy('row_label')
            ->orderBy('number')
            ->get();

        $taken = BookingSeat::query()
            ->where('showtime_id', $showtime->id)
            ->whereHas('booking', fn (Builder $booking): Builder => $booking->holdingSeats())
            ->pluck('seat_id')
            ->flip();

        $blocks = [];

        foreach ($seats->groupBy('row_label') as $label => $rowSeats) {
            $type = $rowSeats->first()->seatType;
            $row = [
                'label' => (string) $label,
                'seats' => $rowSeats->map(fn (Seat $seat): array => [
                    'id' => $seat->id,
                    'code' => $seat->row_label.$seat->number,
                    'active' => (bool) $seat->status,
                    'taken' => $taken->has($seat->id),
                ])->values()->all(),
            ];

            $last = array_key_last($blocks);
            if ($last !== null && $blocks[$last]['type_id'] === $type->id) {
                $blocks[$last]['rows'][] = $row;

                continue;
            }

            $blocks[] = [
                'type_id' => $type->id,
                'type' => $type->translatedName(app()->getLocale()),
                'price' => $this->seatPrice($showtime, $rowSeats->first()),
                'vip' => (int) $type->surcharge > 0,
                'rows' => [$row],
            ];
        }

        return array_map(function (array $block): array {
            unset($block['type_id']);

            return $block;
        }, $blocks);
    }

    /**
     * Hold $seatIds of the showtime for Booking::HOLD_MINUTES. A hold this visitor
     * already has on the showtime is let go first, so going back to change seats works.
     *
     * @param  list<int|string>  $seatIds
     *
     * @throws ValidationException when the showtime stopped selling or a seat is not free
     */
    public function hold(Showtime $showtime, array $seatIds): Booking
    {
        $seatIds = array_values(array_unique(array_map('intval', $seatIds)));

        try {
            $booking = DB::transaction(function () use ($showtime, $seatIds): Booking {
                $showtime = Showtime::query()->onSale()->lockForUpdate()->find($showtime->id)
                    ?? $this->fail('Suất chiếu này đã ngừng bán vé.');

                $this->releaseExpired($showtime->id);
                $this->ownedBookings()->where('showtime_id', $showtime->id)->where('status', Booking::STATUS_PENDING)
                    ->get()->each(fn (Booking $previous): bool => $this->release($previous));

                $seats = Seat::query()
                    ->with('seatType.descriptions')
                    ->where('room_id', $showtime->room_id)
                    ->where('status', true)
                    ->whereIn('id', $seatIds)
                    ->orderByRaw('LENGTH(row_label)')->orderBy('row_label')->orderBy('number')
                    ->get();

                if ($seats->count() !== count($seatIds)) {
                    $this->fail('Có ghế không hợp lệ, vui lòng chọn lại.');
                }

                $taken = BookingSeat::query()->where('showtime_id', $showtime->id)->whereIn('seat_id', $seatIds)->pluck('seat_code');
                if ($taken->isNotEmpty()) {
                    $this->fail('Ghế '.$taken->join(', ').' vừa có người khác chọn, vui lòng chọn ghế khác.');
                }

                $booking = Booking::query()->create([
                    'showtime_id' => $showtime->id,
                    'status' => Booking::STATUS_PENDING,
                    'expires_at' => now()->addMinutes(Booking::HOLD_MINUTES),
                ]);

                foreach ($seats as $seat) {
                    $booking->seats()->create([
                        'showtime_id' => $showtime->id,
                        'seat_id' => $seat->id,
                        'seat_code' => $seat->row_label.$seat->number,
                        'seat_type' => $seat->seatType->translatedName(app()->getLocale()),
                        'price' => $this->seatPrice($showtime, $seat),
                    ]);
                }

                $seatTotal = (int) $booking->seats()->sum('price');
                $booking->update(['seat_total' => $seatTotal, 'total' => $seatTotal]);

                return $booking;
            });
        } catch (UniqueConstraintViolationException) {
            $this->fail('Ghế bạn chọn vừa có người khác giữ, vui lòng chọn lại.');
        }

        session()->push(self::SESSION_KEY, $booking->code);

        return $booking;
    }

    /**
     * A booking this visitor made, with what the checkout page shows (the movie gets its full-size `image_url`).
     */
    public function findOwned(string $code): ?Booking
    {
        $booking = $this->ownedBookings()
            ->where('code', $code)
            ->with(['seats', 'products', 'showtime.movie.descriptions', 'showtime.room.descriptions', 'showtime.room.cinema.descriptions'])
            ->first();

        $movie = $booking?->showtime->movie;
        $movie?->setAttribute('image_url', $movie->image ? $this->files->imageUrl($movie->image) : null);

        return $booking;
    }

    /**
     * Visible snacks, each with its full-size `image_url`.
     *
     * @return Collection<int, Product>
     */
    public function products(): Collection
    {
        return Product::query()->with('descriptions')->visible()->ordered()->get()
            ->each(fn (Product $product): Product => $product->setAttribute('image_url', $product->image ? $this->files->imageUrl($product->image) : null));
    }

    /**
     * Save the chosen snacks (replacing earlier ones) and move the booking to the
     * payment step. The first time, the hold restarts for Booking::HOLD_MINUTES,
     * so the customer has the same time to pay as to choose.
     *
     * @param  array<int|string, int|string|null>  $quantities  product id => quantity
     *
     * @throws ValidationException when the hold time is over
     */
    public function saveProducts(Booking $booking, array $quantities): Booking
    {
        return $this->whilePending($booking, function (Booking $booking) use ($quantities): Booking {
            $quantities = array_filter(array_map('intval', $quantities), fn (int $quantity): bool => $quantity > 0);
            $products = Product::query()->with('descriptions')->visible()->whereIn('id', array_keys($quantities))->get();

            $booking->products()->delete();
            foreach ($products as $product) {
                $booking->products()->create([
                    'product_id' => $product->id,
                    'name' => $product->translatedName(app()->getLocale()),
                    'price' => (int) $product->price,
                    'quantity' => min($quantities[$product->id], self::MAX_PRODUCT_QUANTITY),
                ]);
            }

            $productTotal = (int) $booking->products()->sum(DB::raw('price * quantity'));
            $booking->fill([
                'product_total' => $productTotal,
                'total' => $booking->seat_total + $productTotal,
            ]);

            if (! $booking->isAtCheckout()) {
                $booking->fill(['checkout_started_at' => now(), 'expires_at' => now()->addMinutes(Booking::HOLD_MINUTES)]);
            }

            $booking->save();

            return $booking;
        });
    }

    /**
     * Keep the contact the tickets go to. The QR to pay is shown after this.
     *
     * @param  array{customer_name: string, customer_email: string, customer_phone: string}  $contact
     *
     * @throws ValidationException when the hold time is over
     */
    public function saveContact(Booking $booking, array $contact): Booking
    {
        return $this->whilePending($booking, function (Booking $booking) use ($contact): Booking {
            $booking->update($contact);

            return $booking;
        });
    }

    /**
     * Mark a booking paid by a bank transfer, only if it is still unpaid, its
     * seats are still held, the transfer was booked before the hold ended and
     * the amount is exactly the total. Call inside a transaction.
     *
     * @return bool true when this transfer paid the booking
     */
    public function payByTransfer(int $bookingId, int $amount, CarbonInterface $bookedAt): bool
    {
        return Booking::query()
            ->whereKey($bookingId)
            ->where('status', Booking::STATUS_PENDING)
            ->where('expires_at', '>=', $bookedAt)
            ->where('total', $amount)
            ->update(['status' => Booking::STATUS_PAID, 'paid_at' => now()]) === 1;
    }

    /**
     * What the customer scans and types to pay by bank transfer, or null while
     * no receiving account is configured (config/services.php, `vietqr`).
     *
     * @return array{image: string, bank: string, account: string, account_name: ?string, amount: int, content: string}|null
     */
    public function qrPayment(Booking $booking): ?array
    {
        $bank = config('services.vietqr.bank');
        $account = config('services.vietqr.account');

        if (blank($bank) || blank($account)) {
            return null;
        }

        $accountName = config('services.vietqr.account_name');
        $query = http_build_query(array_filter([
            'amount' => $booking->total,
            'addInfo' => $booking->transferContent(),
            'accountName' => $accountName,
        ]), '', '&', PHP_QUERY_RFC3986);

        return [
            'image' => 'https://img.vietqr.io/image/'.rawurlencode($bank).'-'.rawurlencode($account).'-compact2.png?'.$query,
            'bank' => $bank,
            'account' => $account,
            'account_name' => $accountName,
            'amount' => $booking->total,
            'content' => $booking->transferContent(),
        ];
    }

    /**
     * Let go of an unpaid booking and free its seats.
     */
    public function cancel(Booking $booking): void
    {
        DB::transaction(fn (): bool => $this->release(Booking::query()->lockForUpdate()->findOrFail($booking->id)));
    }

    /**
     * Cancel unpaid bookings whose hold time is over and free their seats.
     * Runs before each hold and every minute from the scheduler.
     *
     * @return int the number of bookings cancelled
     */
    public function releaseExpired(?int $showtimeId = null): int
    {
        return DB::transaction(function () use ($showtimeId): int {
            $ids = Booking::query()->expired()
                ->when($showtimeId, fn (Builder $query): Builder => $query->where('showtime_id', $showtimeId))
                ->lockForUpdate()
                ->pluck('id');

            if ($ids->isEmpty()) {
                return 0;
            }

            BookingSeat::query()->whereIn('booking_id', $ids)->delete();
            Booking::query()->whereIn('id', $ids)->update(['status' => Booking::STATUS_CANCELLED]);

            return $ids->count();
        });
    }

    /**
     * Delete unpaid bookings cancelled more than Booking::PURGE_AFTER_MINUTES
     * ago, with their seats and snacks. They are kept that long so a customer
     * who reloads the page is still sent back to the seat plan.
     *
     * @return int the number of bookings deleted
     */
    public function purgeCancelled(): int
    {
        return Booking::query()->stale()->delete();
    }

    /**
     * The visitor made this booking, even if it was deleted since.
     */
    public function wasMadeHere(string $code): bool
    {
        return in_array($code, (array) session(self::SESSION_KEY, []), true);
    }

    public function movieUrl(Showtime $showtime): ?string
    {
        return $this->urls->detail($showtime->movie, app()->getLocale());
    }

    /**
     * Seat codes of a booking grouped by seat type: ['VIP' => ['L12', 'L13']].
     *
     * @return array<string, list<string>>
     */
    public function seatsByType(Booking $booking): array
    {
        return $booking->seats->groupBy('seat_type')
            ->map(fn ($seats): array => $seats->pluck('seat_code')->all())
            ->all();
    }

    /**
     * Run $change on the locked booking if it is still held; otherwise free its
     * seats (the release is kept) and fail.
     *
     * @param  callable(Booking): Booking  $change
     *
     * @throws ValidationException when the hold time is over
     */
    private function whilePending(Booking $booking, callable $change): Booking
    {
        $changed = DB::transaction(function () use ($booking, $change): ?Booking {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $booking->isPending()) {
                $this->release($booking);

                return null;
            }

            return $change($booking);
        });

        return $changed ?? $this->fail('Đã hết '.Booking::HOLD_MINUTES.' phút giữ ghế, ghế đã được trả lại. Vui lòng chọn lại.');
    }

    private function seatPrice(Showtime $showtime, Seat $seat): int
    {
        return $showtime->price + (int) $seat->seatType->surcharge;
    }

    /**
     * Cancel $booking if still unpaid and free its seats. Call inside a transaction.
     */
    private function release(Booking $booking): bool
    {
        if ($booking->status !== Booking::STATUS_PENDING) {
            return false;
        }

        $booking->seats()->delete();

        return $booking->update(['status' => Booking::STATUS_CANCELLED]);
    }

    /**
     * @return Builder<Booking>
     */
    private function ownedBookings(): Builder
    {
        return Booking::query()->whereIn('code', (array) session(self::SESSION_KEY, []));
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['seats' => $message]);
    }
}
