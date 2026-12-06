<?php

namespace Tests\Feature;

use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Room;
use App\Models\Showtime;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShowtimeManagementTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    private Movie $movie;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
        $this->travelTo('2027-01-01 08:00:00');

        $cinema = Cinema::query()->create(['status' => 1]);
        $cinema->descriptions()->create(['language_code' => 'vi', 'name' => 'Rạp Trung Tâm']);
        $this->room = $this->makeRoom($cinema, 'Phòng 1', ['2D']);
        $this->movie = $this->makeMovie('Phim Hay', 120, ['2D', '3D'], '2027-01-01');
    }

    public function test_only_permitted_admins_open_the_schedule(): void
    {
        $this->get(route('showtimesIndex'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['movies']]))
            ->get(route('showtimesIndex'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('showtimesIndex'))->assertOk()->assertSeeText('Lịch chiếu');
    }

    public function test_admin_creates_a_showtime_with_end_time_and_price_from_the_price_table(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('showtimesCreate'))->assertOk()->assertSee('Phim Hay');

        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-04T19:00']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('showtimesIndex', ['date' => '2027-01-04', 'cinema_id' => $this->room->cinema_id]));

        $showtime = Showtime::query()->sole();
        $this->assertSame('2027-01-04 19:00', $showtime->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2027-01-04 21:20', $showtime->ends_at->format('Y-m-d H:i'));
        $this->assertSame(75000, $showtime->price);
        $this->assertSame(Showtime::STATUS_DRAFT, $showtime->status);

        $this->get(route('showtimesIndex', ['date' => '2027-01-04']))->assertOk()->assertSeeText('Phim Hay')->assertSeeText('75.000 đ');
    }

    public function test_end_time_is_rounded_up_to_five_minutes(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $movie = $this->makeMovie('Phim Lẻ', 97, ['2D']);

        $this->post(route('showtimesStore'), $this->payload(['movie_id' => $movie->id, 'starts_at' => '2027-01-04T09:00']))
            ->assertSessionHasNoErrors();

        $this->assertSame('11:00', Showtime::query()->sole()->ends_at->format('H:i'));
    }

    public function test_weekend_and_3d_use_their_own_price_and_a_typed_price_wins(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $room3d = $this->makeRoom($this->room->cinema, 'Phòng 3D', ['2D', '3D']);

        $this->post(route('showtimesStore'), $this->payload(['room_id' => $room3d->id, 'format' => '3D', 'starts_at' => '2027-01-08T19:00']))
            ->assertSessionHasNoErrors();
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-09T10:00', 'price' => 50000]))
            ->assertSessionHasNoErrors();

        $this->assertSame([120000, 50000], Showtime::query()->orderBy('starts_at')->pluck('price')->all());
    }

    public function test_showtimes_of_a_room_cannot_overlap_including_cleaning_time(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-04T19:00']))->assertSessionHasNoErrors();

        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-04T21:00']))->assertSessionHasErrors('starts_at');
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-04T17:30']))->assertSessionHasErrors('starts_at');
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-04T21:20']))->assertSessionHasNoErrors();

        $otherRoom = $this->makeRoom($this->room->cinema, 'Phòng 2', ['2D']);
        $this->post(route('showtimesStore'), $this->payload(['room_id' => $otherRoom->id, 'starts_at' => '2027-01-04T19:30']))->assertSessionHasNoErrors();

        $this->assertSame(3, Showtime::query()->count());
    }

    public function test_moving_a_showtime_ignores_its_own_slot(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-04T19:00']));
        $showtime = Showtime::query()->sole();

        $this->get(route('showtimesEdit', $showtime))->assertOk();
        $this->put(route('showtimesUpdate', $showtime), $this->payload(['starts_at' => '2027-01-04T19:30', 'status' => 1]))
            ->assertSessionHasNoErrors();

        $this->assertSame('21:50', $showtime->refresh()->ends_at->format('H:i'));
        $this->assertSame(Showtime::STATUS_PUBLISHED, $showtime->status);
    }

    public function test_format_must_be_supported_by_the_movie_and_the_room(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->post(route('showtimesStore'), $this->payload(['format' => '3D']))->assertSessionHasErrors('format');

        $movie2d = $this->makeMovie('Chỉ 2D', 90, ['2D']);
        $room3d = $this->makeRoom($this->room->cinema, 'Phòng 3D', ['2D', '3D']);
        $this->post(route('showtimesStore'), $this->payload(['movie_id' => $movie2d->id, 'room_id' => $room3d->id, 'format' => '3D']))
            ->assertSessionHasErrors('format');

        $this->assertDatabaseCount('showtimes', 0);
    }

    public function test_showtime_must_be_in_the_future_and_after_the_release_date(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $upcoming = $this->makeMovie('Sắp chiếu', 100, ['2D'], '2027-02-01');

        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2026-12-31T19:00']))->assertSessionHasErrors('starts_at');
        $this->post(route('showtimesStore'), $this->payload(['movie_id' => $upcoming->id, 'starts_at' => '2027-01-31T19:00']))->assertSessionHasErrors('starts_at');
        $this->post(route('showtimesStore'), $this->payload(['movie_id' => $upcoming->id, 'starts_at' => '2027-02-01T09:00']))->assertSessionHasNoErrors();
    }

    public function test_hidden_movies_and_rooms_cannot_be_scheduled(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->movie->update(['status' => 0]);

        $this->post(route('showtimesStore'), $this->payload())->assertSessionHasErrors('movie_id');
        $this->assertDatabaseCount('showtimes', 0);
    }

    public function test_started_showtimes_cannot_be_changed_or_deleted(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-04T19:00']));
        $showtime = Showtime::query()->sole();

        $this->travelTo('2027-01-04 19:05:00');

        $this->get(route('showtimesEdit', $showtime))->assertRedirect();
        $this->put(route('showtimesUpdate', $showtime), $this->payload(['starts_at' => '2027-01-05T19:00']))->assertForbidden();
        $this->delete(route('showtimesDestroy', $showtime))->assertSessionHasErrors('showtime');
        $this->assertModelExists($showtime);
    }

    public function test_admin_publishes_and_deletes_a_showtime(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('showtimesStore'), $this->payload());
        $showtime = Showtime::query()->sole();

        $this->patch(route('showtimesUpdateStatus', $showtime), ['status' => 1])->assertRedirect();
        $this->assertSame(Showtime::STATUS_PUBLISHED, $showtime->refresh()->status);

        $this->delete(route('showtimesDestroy', $showtime))->assertRedirect();
        $this->assertModelMissing($showtime);
    }

    public function test_room_and_movie_with_showtimes_cannot_be_deleted_for_good(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('showtimesStore'), $this->payload());

        $this->delete(route('roomsDestroy', $this->room));
        $this->delete(route('roomsForceDestroy', $this->room))->assertSessionHasErrors('forceDestroy');
        $this->delete(route('moviesDestroy', $this->movie));
        $this->delete(route('moviesForceDestroy', $this->movie))->assertSessionHasErrors('forceDestroy');

        $this->assertDatabaseHas('rooms', ['id' => $this->room->id]);
        $this->assertDatabaseHas('movies', ['id' => $this->movie->id]);
    }

    public function test_admin_updates_the_price_table(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('ticketPricesIndex'))->assertOk()->assertSee('75000');

        $prices = ['2D' => ['weekday' => 70000, 'weekend' => 85000], '3D' => ['weekday' => 95000, 'weekend' => 110000]];
        $this->put(route('ticketPricesUpdate'), ['prices' => $prices])->assertSessionHasNoErrors()->assertRedirect();
        $this->put(route('ticketPricesUpdate'), ['prices' => ['2D' => ['weekday' => -1]]])->assertSessionHasErrors(['prices.2D.weekday', 'prices.3D.weekend']);

        $this->assertDatabaseHas('ticket_prices', ['format' => '3D', 'day_type' => 'weekend', 'price' => 110000]);
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-04T19:00']));
        $this->assertSame(70000, Showtime::query()->sole()->price);
    }

    public function test_admin_creates_many_showtimes_and_sees_the_skipped_ones(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $room2 = $this->makeRoom($this->room->cinema, 'Phòng 2', ['2D']);
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-05T19:00']));
        $this->get(route('showtimesBulkCreate'))->assertOk()->assertSee('Phòng 2');

        $this->post(route('showtimesBulkStore'), [
            'movie_id' => $this->movie->id,
            'format' => '2D',
            'room_ids' => [$this->room->id, $room2->id],
            'date_from' => '2027-01-04',
            'date_to' => '2027-01-05',
            'time_slots' => '9:00, 19:30 , 14:00',
            'price' => '',
            'status' => 1,
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('showtimesIndex', ['date' => '2027-01-04']))
            ->assertSessionHas('status', 'Đã tạo 11 suất chiếu.')
            ->assertSessionHas('skipped', fn (array $skipped): bool => count($skipped) === 1
                && $skipped[0]['starts_at'] === '19:30 05/01/2027'
                && str_contains($skipped[0]['room'], 'Phòng 1'));

        $this->assertSame(12, Showtime::query()->count());
        $this->assertSame(11, Showtime::query()->where('status', Showtime::STATUS_PUBLISHED)->count());
        $this->assertSame(
            ['09:00', '14:00', '19:30'],
            Showtime::query()->where('room_id', $room2->id)->whereDate('starts_at', '2027-01-04')->orderBy('starts_at')->get()
                ->map(fn (Showtime $showtime): string => $showtime->starts_at->format('H:i'))->all(),
        );

        $this->get(route('showtimesIndex', ['date' => '2027-01-05']))->assertOk();
    }

    public function test_bulk_create_validates_times_and_range(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $base = [
            'movie_id' => $this->movie->id,
            'format' => '2D',
            'room_ids' => [$this->room->id],
            'date_from' => '2027-01-04',
            'date_to' => '2027-01-05',
            'time_slots' => '09:00',
            'status' => 0,
        ];

        $this->post(route('showtimesBulkStore'), [...$base, 'time_slots' => '9h, 25:00'])->assertSessionHasErrors('times.0');
        $this->post(route('showtimesBulkStore'), [...$base, 'date_to' => '2027-01-20'])->assertSessionHasErrors('date_to');
        $this->post(route('showtimesBulkStore'), [...$base, 'room_ids' => []])->assertSessionHasErrors('room_ids');
        $this->assertDatabaseCount('showtimes', 0);
    }

    public function test_admin_copies_a_week_as_drafts_with_current_prices(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-04T19:00', 'status' => 1, 'price' => 50000]));
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-08T09:00', 'status' => 1]));
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-15T09:00']));
        $this->get(route('showtimesCopyCreate', ['date' => '2027-01-04']))->assertOk();

        $this->post(route('showtimesCopyStore'), ['source_from' => '2027-01-04', 'target_from' => '2027-01-11', 'days' => 7])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Đã sao chép 1 suất chiếu (trạng thái nháp).')
            ->assertSessionHas('skipped', fn (array $skipped): bool => count($skipped) === 1 && $skipped[0]['starts_at'] === '09:00 15/01/2027');

        $copy = Showtime::query()->where('starts_at', '2027-01-11 19:00:00')->sole();
        $this->assertSame(Showtime::STATUS_DRAFT, $copy->status);
        $this->assertSame(75000, $copy->price);
        $this->assertSame('2027-01-11 21:20', $copy->ends_at->format('Y-m-d H:i'));

        $this->post(route('showtimesCopyStore'), ['source_from' => '2027-01-04', 'target_from' => '2027-01-04', 'days' => 7])
            ->assertSessionHasErrors('target_from');
    }

    public function test_timeline_lists_rooms_with_their_showtimes(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->makeRoom($this->room->cinema, 'Phòng trống', ['2D']);
        $this->post(route('showtimesStore'), $this->payload(['starts_at' => '2027-01-04T19:00']));

        $this->get(route('showtimesIndex', ['date' => '2027-01-04', 'view' => 'timeline']))
            ->assertOk()
            ->assertSeeText('Phòng trống')
            ->assertSeeText('19:00 Phim Hay')
            ->assertSee('phòng trống lúc 21:20', false);

        $this->get(route('showtimesIndex', ['view' => 'grid']))->assertSessionHasErrors('view');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'movie_id' => $this->movie->id,
            'room_id' => $this->room->id,
            'format' => '2D',
            'starts_at' => '2027-01-04T19:00',
            'price' => '',
            'status' => 0,
            ...$overrides,
        ];
    }

    /**
     * @param  list<string>  $formats
     */
    private function makeRoom(Cinema $cinema, string $name, array $formats): Room
    {
        $room = Room::query()->create(['cinema_id' => $cinema->id, 'formats' => $formats, 'status' => 1]);
        $room->descriptions()->create(['language_code' => 'vi', 'name' => $name]);

        return $room;
    }

    /**
     * @param  list<string>  $formats
     */
    private function makeMovie(string $name, int $duration, array $formats, ?string $releaseDate = null): Movie
    {
        $movie = Movie::query()->create(['duration' => $duration, 'formats' => $formats, 'release_date' => $releaseDate, 'rating' => 'P', 'status' => 1]);
        $movie->descriptions()->create(['language_code' => 'vi', 'name' => $name]);

        return $movie;
    }
}
