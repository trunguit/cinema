<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Room;
use App\Models\Seat;
use App\Models\SeatType;
use App\Models\Showtime;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingSeatPageTest extends TestCase
{
    use RefreshDatabase;

    private Room $room;

    private Movie $movie;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
        $this->travelTo('2027-01-04 10:00:00');

        $moviePage = Category::query()->create(['parent_id' => 0, 'template' => 'movie', 'status' => 1]);
        $moviePage->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim', 'slug' => 'phim']);

        $this->movie = Movie::query()->create(['duration' => 100, 'formats' => ['2D'], 'rating' => 'P', 'status' => 1]);
        $this->movie->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim Hay', 'slug' => 'phim-hay']);

        $cinema = Cinema::query()->create(['status' => 1]);
        $cinema->descriptions()->create(['language_code' => 'vi', 'name' => 'Rạp Trung Tâm']);
        $this->room = Room::query()->create(['cinema_id' => $cinema->id, 'formats' => ['2D'], 'status' => 1]);
        $this->room->descriptions()->create(['language_code' => 'vi', 'name' => 'Phòng 1']);

        $normal = $this->makeSeatType('Thường', 0);
        $vip = $this->makeSeatType('VIP', 15000);
        foreach (['A' => $normal, 'B' => $normal, 'C' => $vip] as $row => $type) {
            foreach (range(1, 4) as $number) {
                Seat::query()->create(['room_id' => $this->room->id, 'seat_type_id' => $type->id, 'row_label' => $row, 'number' => $number, 'status' => ! ($row === 'A' && $number === 1)]);
            }
        }
    }

    public function test_the_seat_page_draws_the_room_with_prices_per_seat_type(): void
    {
        $showtime = $this->makeShowtime('2027-01-04 20:00');
        $earlier = $this->makeShowtime('2027-01-04 17:00');

        $this->assertMatchesRegularExpression('/^[a-z0-9]{10}$/', $showtime->code);
        $this->assertNotSame($showtime->code, $earlier->code);
        $this->assertSame(url('/dat-ve/'.$showtime->code), $showtime->bookingUrl());

        $response = $this->get($showtime->bookingUrl())->assertOk();

        $response->assertSeeText('Phim Hay')
            ->assertSeeText('Rạp Trung Tâm')
            ->assertSeeText('Phòng 1 · 2D')
            ->assertSeeText('Thứ hai, 04/01/2027')
            ->assertSeeInOrder(['Thường · 75.000đ', 'data-seat-code="A2"', 'data-seat-code="B4"', 'VIP · 90.000đ', 'data-seat-code="C1"'], false)
            ->assertSee('data-seat-price="90000"', false)
            ->assertDontSee('data-seat-code="A1"', false)
            ->assertSee('seat-gap', false)
            ->assertSee('href="'.url('/phim/phim-hay.html').'"', false);

        $this->assertSame(11, substr_count($response->getContent(), 'seat-available'));
        $this->assertSame(4, substr_count($response->getContent(), 'seat-available seat-vip'));
    }

    public function test_only_a_showtime_on_sale_can_be_booked(): void
    {
        $this->get($this->makeShowtime('2027-01-04 09:00')->bookingUrl())->assertNotFound();
        $this->get($this->makeShowtime('2027-01-04 20:00', Showtime::STATUS_DRAFT)->bookingUrl())->assertNotFound();
        $this->get('/dat-ve/khongtonta1')->assertNotFound();
        $this->get('/dat-ve/'.$this->makeShowtime('2027-01-04 19:00')->id)->assertNotFound();

        $showtime = $this->makeShowtime('2027-01-04 21:00');
        $this->room->update(['status' => 0]);
        $this->get($showtime->bookingUrl())->assertNotFound();
    }

    private function makeSeatType(string $name, int $surcharge): SeatType
    {
        $type = SeatType::query()->create(['surcharge' => $surcharge, 'status' => 1]);
        $type->descriptions()->create(['language_code' => 'vi', 'name' => $name]);

        return $type;
    }

    private function makeShowtime(string $startsAt, int $status = Showtime::STATUS_PUBLISHED): Showtime
    {
        return Showtime::query()->create([
            'movie_id' => $this->movie->id,
            'room_id' => $this->room->id,
            'format' => '2D',
            'starts_at' => $startsAt,
            'ends_at' => now()->parse($startsAt)->addMinutes(120),
            'price' => 75000,
            'status' => $status,
        ]);
    }
}
