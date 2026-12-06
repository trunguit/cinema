<?php

namespace App\Services;

use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Room;
use App\Models\Showtime;
use App\Models\TicketPrice;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Reads and changes showtimes while keeping the rules of a room schedule:
 * the movie and the room support the format, the movie is released, and no
 * two showtimes of a room overlap (cleaning time included).
 */
class ShowtimeService extends BaseService
{
    /**
     * Showtimes of one day, ordered by start time then room.
     *
     * @param  array{cinema_id?: int|string|null, movie_id?: int|string|null}  $filters
     * @return Collection<int, Showtime>
     */
    public function getSchedule(CarbonInterface $date, array $filters): Collection
    {
        return Showtime::query()
            ->with(['movie.descriptions', 'room.descriptions', 'room.cinema.descriptions'])
            ->onDate($date)
            ->when($filters['cinema_id'] ?? null, fn (Builder $query, int|string $cinemaId): Builder => $query->inCinema((int) $cinemaId))
            ->when($filters['movie_id'] ?? null, fn (Builder $query, int|string $movieId): Builder => $query->ofMovie((int) $movieId))
            ->orderBy('starts_at')
            ->orderBy('room_id')
            ->get();
    }

    /**
     * Choices of the schedule filters.
     *
     * @return array{cinemas: Collection<int, Cinema>, movies: Collection<int, Movie>}
     */
    public function filterOptions(): array
    {
        return [
            'cinemas' => Cinema::query()->with('descriptions')->ordered()->get(),
            'movies' => Movie::query()->with('descriptions')->ordered()->get(),
        ];
    }

    /**
     * Choices of the showtime form: visible movies, and visible rooms grouped by cinema name.
     *
     * @return array{roomsByCinema: Collection<string, Collection<int, Room>>, movies: Collection<int, Movie>, formats: array<string, string>, statuses: array<int, string>}
     */
    public function formOptions(): array
    {
        return [
            'roomsByCinema' => Room::query()
                ->with(['descriptions', 'cinema.descriptions'])
                ->visible()
                ->whereHas('cinema')
                ->ordered()
                ->get()
                ->groupBy(fn (Room $room): string => $room->cinema->translatedName()),
            'movies' => Movie::query()->with('descriptions')->visible()->ordered()->get(),
            'formats' => Movie::FORMATS,
            'statuses' => Showtime::STATUSES,
        ];
    }

    /**
     * A draft showtime prefilled for the create form (9:00 of $date).
     */
    public function newShowtime(CarbonInterface $date, ?int $roomId = null, ?int $movieId = null): Showtime
    {
        return new Showtime([
            'room_id' => $roomId,
            'movie_id' => $movieId,
            'format' => '2D',
            'starts_at' => CarbonImmutable::instance($date)->setTime(9, 0),
            'status' => Showtime::STATUS_DRAFT,
        ]);
    }

    public function updateStatus(Showtime $showtime, int $status): void
    {
        $this->saveModel($showtime, ['status' => $status]);
    }

    /**
     * Delete a showtime that has not started yet.
     */
    public function delete(Showtime $showtime): void
    {
        if ($showtime->hasStarted()) {
            $this->fail('showtime', 'Suất chiếu đã bắt đầu, không xóa được.');
        }

        $showtime->delete();
    }

    /**
     * Create one showtime for every day × room × time. A slot that breaks a
     * rule (overlap, past, format...) is skipped and reported, the others are kept.
     *
     * @param  array{movie_id: int|string, format: string, room_ids: list<int|string>, date_from: string, date_to: string, times: list<string>, price?: int|string|null, status: int|string}  $data
     * @return array{created: int, skipped: list<array{starts_at: string, room: string, reason: string}>}
     */
    public function createMany(array $data): array
    {
        $roomNames = $this->roomNames($data['room_ids']);
        $slots = [];

        foreach (CarbonImmutable::parse($data['date_from'])->daysUntil($data['date_to']) as $day) {
            foreach ($data['room_ids'] as $roomId) {
                foreach ($data['times'] as $time) {
                    $slots[] = [
                        'movie_id' => $data['movie_id'],
                        'room_id' => (int) $roomId,
                        'format' => $data['format'],
                        'starts_at' => $day->format('Y-m-d').' '.$time,
                        'price' => $data['price'] ?? null,
                        'status' => $data['status'],
                    ];
                }
            }
        }

        return $this->saveEach($slots, $roomNames);
    }

    /**
     * Copy the showtimes of $days days from $sourceFrom to the same times
     * starting at $targetFrom. Copies are drafts priced with the current table.
     *
     * @return array{created: int, skipped: list<array{starts_at: string, room: string, reason: string}>}
     */
    public function copyRange(CarbonInterface $sourceFrom, CarbonInterface $targetFrom, int $days, ?int $cinemaId = null): array
    {
        $sourceFrom = CarbonImmutable::instance($sourceFrom)->startOfDay();
        $shiftDays = (int) $sourceFrom->diffInDays(CarbonImmutable::instance($targetFrom)->startOfDay());

        $sources = Showtime::query()
            ->where('starts_at', '>=', $sourceFrom)
            ->where('starts_at', '<', $sourceFrom->addDays($days))
            ->when($cinemaId, fn (Builder $query, int $cinemaId): Builder => $query->inCinema($cinemaId))
            ->orderBy('starts_at')
            ->get();

        $slots = $sources->map(fn (Showtime $source): array => [
            'movie_id' => $source->movie_id,
            'room_id' => $source->room_id,
            'format' => $source->format,
            'starts_at' => $source->starts_at->addDays($shiftDays)->format('Y-m-d H:i'),
            'price' => null,
            'status' => Showtime::STATUS_DRAFT,
        ])->all();

        return $this->saveEach($slots, $this->roomNames($sources->pluck('room_id')->unique()->all()));
    }

    /**
     * Rooms to draw on the timeline of $date, each with its showtimes of that day.
     * Hidden rooms are listed only when they still have a showtime that day.
     *
     * @return Collection<int, Room>
     */
    public function getTimeline(CarbonInterface $date, ?int $cinemaId = null, ?int $movieId = null): Collection
    {
        $showtimes = $this->getSchedule($date, ['cinema_id' => $cinemaId, 'movie_id' => $movieId])->groupBy('room_id');

        return Room::query()
            ->with(['descriptions', 'cinema.descriptions'])
            ->whereHas('cinema')
            ->when($cinemaId, fn (Builder $query, int $cinemaId): Builder => $query->where('cinema_id', $cinemaId))
            ->where(fn (Builder $query): Builder => $query->visible()->orWhereIn('id', $showtimes->keys()))
            ->orderBy('cinema_id')
            ->ordered()
            ->get()
            ->each(fn (Room $room): Room => $room->setRelation('showtimes', $showtimes->get($room->id, new Collection)));
    }

    /**
     * Save each slot in its own transaction and collect the ones refused.
     *
     * @param  list<array<string, mixed>>  $slots
     * @param  array<int, string>  $roomNames
     * @return array{created: int, skipped: list<array{starts_at: string, room: string, reason: string}>}
     */
    /** Short Vietnamese weekday names, indexed by Carbon's dayOfWeek (0 = Sunday). */
    private const array WEEKDAYS = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];

    /**
     * Showtimes of a movie a customer can buy in the next $days days, for the ticket popup,
     * ordered by province, cinema, then start time. Names are in the current locale.
     *
     * @return array{
     *     dates: list<array{date: string, day: string, month: string, weekday: string}>,
     *     showtimes: list<array{id: int, date: string, time: string, format: string, province_id: int, province: string, cinema_id: int, cinema: string, address: ?string, room: string, url: string}>
     * }
     */
    public function onSaleForMovie(Movie $movie, int $days = 14): array
    {
        $locale = app()->getLocale();

        $showtimes = Showtime::query()
            ->ofMovie($movie->id)
            ->onSale()
            ->where('starts_at', '<=', today()->addDays($days - 1)->endOfDay())
            ->with(['room.descriptions', 'room.cinema.descriptions', 'room.cinema.province'])
            ->orderBy('starts_at')
            ->get()
            ->sortBy(fn (Showtime $showtime): array => [
                $showtime->room->cinema->province?->sort_order ?? PHP_INT_MAX,
                $showtime->room->cinema->sort_order,
                $showtime->room->cinema_id,
                $showtime->starts_at->getTimestamp(),
            ])
            ->values();

        $dates = $showtimes->map(fn (Showtime $showtime): string => $showtime->starts_at->toDateString())->unique()->sort()->values()
            ->map(function (string $date): array {
                $day = CarbonImmutable::parse($date);

                return ['date' => $date, 'day' => $day->format('d'), 'month' => $day->format('m'), 'weekday' => self::WEEKDAYS[$day->dayOfWeek]];
            });

        return [
            'dates' => $dates->all(),
            'showtimes' => $showtimes->map(function (Showtime $showtime) use ($locale): array {
                $cinema = $showtime->room->cinema;

                return [
                    'id' => $showtime->id,
                    'date' => $showtime->starts_at->toDateString(),
                    'time' => $showtime->starts_at->format('H:i'),
                    'format' => $showtime->format,
                    'province_id' => (int) $cinema->province_id,
                    'province' => $cinema->province?->name ?? 'Khác',
                    'cinema_id' => $cinema->id,
                    'cinema' => $cinema->translatedName($locale),
                    'address' => ($cinema->translation($locale) ?? $cinema->translation())?->address,
                    'room' => $showtime->room->translatedName($locale),
                    'url' => $showtime->bookingUrl(),
                ];
            })->all(),
        ];
    }

    private function saveEach(array $slots, array $roomNames): array
    {
        $created = 0;
        $skipped = [];

        foreach ($slots as $slot) {
            try {
                $this->save(new Showtime, $slot);
                $created++;
            } catch (ValidationException $exception) {
                $skipped[] = [
                    'starts_at' => CarbonImmutable::parse($slot['starts_at'])->format('H:i d/m/Y'),
                    'room' => $roomNames[$slot['room_id']] ?? '#'.$slot['room_id'],
                    'reason' => collect($exception->errors())->flatten()->first(),
                ];
            }
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * @param  list<int|string>  $roomIds
     * @return array<int, string>
     */
    private function roomNames(array $roomIds): array
    {
        return Room::withTrashed()
            ->with(['descriptions', 'cinema.descriptions'])
            ->whereKey($roomIds)
            ->get()
            ->mapWithKeys(fn (Room $room): array => [$room->id => $room->cinema?->translatedName().' · '.$room->translatedName()])
            ->all();
    }

    /**
     * @param  array{movie_id: int|string, room_id: int|string, format: string, starts_at: string, price?: int|string|null, status?: int|string|null}  $data
     */
    public function save(Showtime $showtime, array $data): Showtime
    {
        return $this->transaction(function () use ($showtime, $data): Showtime {
            /*
             * Locking the room row makes two admins adding a showtime to the
             * same room wait for each other, so the overlap check below can
             * not be passed by both at the same time.
             */
            $room = Room::query()->with('descriptions')->lockForUpdate()->find($data['room_id']);
            $movie = Movie::query()->with('descriptions')->find($data['movie_id']);
            $format = $data['format'];
            $startsAt = CarbonImmutable::parse($data['starts_at'])->startOfMinute();

            if ($room === null || $room->status !== 1) {
                $this->fail('room_id', 'Phòng không tồn tại hoặc đang ẩn.');
            }

            if ($movie === null || $movie->status !== 1) {
                $this->fail('movie_id', 'Phim không tồn tại hoặc đang ẩn.');
            }

            if ($startsAt->isPast()) {
                $this->fail('starts_at', 'Giờ chiếu đã qua.');
            }

            if (! in_array($format, $movie->supportedFormats(), true)) {
                $this->fail('format', 'Phim "'.$movie->translatedName().'" không có bản '.$format.'.');
            }

            if (! in_array($format, $room->supportedFormats(), true)) {
                $this->fail('format', 'Phòng "'.$room->translatedName().'" không chiếu được phim '.$format.'.');
            }

            if (! $movie->duration) {
                $this->fail('movie_id', 'Phim "'.$movie->translatedName().'" chưa có thời lượng.');
            }

            if ($movie->release_date && $startsAt->lt($movie->release_date->startOfDay())) {
                $this->fail('starts_at', 'Phim khởi chiếu từ ngày '.$movie->release_date->format('d/m/Y').'.');
            }

            $endsAt = $this->endsAt($startsAt, $movie->duration);

            $conflict = Showtime::query()
                ->overlapping($room->id, $startsAt, $endsAt)
                ->when($showtime->exists, fn ($query) => $query->whereKeyNot($showtime->getKey()))
                ->with('movie.descriptions')
                ->orderBy('starts_at')
                ->first();

            if ($conflict !== null) {
                $this->fail('starts_at', sprintf(
                    'Phòng đã có suất "%s" từ %s đến %s (đã gồm %d phút dọn phòng).',
                    $conflict->movie->translatedName(),
                    $conflict->starts_at->format('H:i d/m'),
                    $conflict->ends_at->format('H:i d/m'),
                    Showtime::CLEANING_MINUTES,
                ));
            }

            $price = filled($data['price'] ?? null) ? (int) $data['price'] : TicketPrice::priceFor($format, $startsAt);

            if ($price === null) {
                $this->fail('price', 'Bảng giá chưa có giá vé '.$format.' cho ngày này. Hãy nhập giá.');
            }

            $this->saveModel($showtime, [
                'movie_id' => $movie->id,
                'room_id' => $room->id,
                'format' => $format,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'price' => $price,
                'status' => (int) ($data['status'] ?? $showtime->status ?? Showtime::STATUS_DRAFT),
            ]);

            return $showtime;
        });
    }

    /**
     * When the room is free again: movie length plus cleaning time, rounded up to 5 minutes.
     */
    public function endsAt(CarbonInterface $startsAt, int $durationMinutes): CarbonImmutable
    {
        return CarbonImmutable::instance($startsAt)
            ->addMinutes($durationMinutes + Showtime::CLEANING_MINUTES)
            ->ceilMinute(5);
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
