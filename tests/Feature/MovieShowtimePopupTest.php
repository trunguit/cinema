<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Province;
use App\Models\Room;
use App\Models\Showtime;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovieShowtimePopupTest extends TestCase
{
    use RefreshDatabase;

    private Movie $movie;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
        $this->travelTo('2027-01-04 10:00:00');

        $this->movie = Movie::query()->create(['duration' => 100, 'formats' => ['2D', '3D'], 'rating' => 'P', 'status' => 1]);
        $this->movie->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim Hay', 'slug' => 'phim-hay']);
    }

    public function test_the_buy_button_opens_a_popup_that_loads_this_movies_showtimes(): void
    {
        $moviePage = Category::query()->create(['parent_id' => 0, 'template' => 'movie', 'status' => 1]);
        $moviePage->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim', 'slug' => 'phim']);

        $this->get('/phim/phim-hay.html')->assertOk()
            ->assertSee('data-target="#showtime-modal"', false)
            ->assertSee('id="showtime-modal"', false)
            ->assertSee('data-url="'.route('showtimes.movie', ['movie' => $this->movie, 'lang' => 'vi']).'"', false);
    }

    public function test_it_lists_only_showtimes_on_sale_grouped_data_sorted_by_province_then_cinema(): void
    {
        $hanoi = Province::query()->where('sort_order', '>', 0)->orderByDesc('sort_order')->firstOrFail();
        $saigon = Province::query()->ordered()->firstOrFail();

        $farRoom = $this->makeRoom($this->makeCinema('Rạp Xa', $hanoi), 'Phòng 9');
        $room = $this->makeRoom($this->makeCinema('Rạp Gần', $saigon, 'Số 1 Lê Lợi'), 'Phòng 1');

        $evening = $this->makeShowtime($room, '2027-01-04 20:00', '3D');
        $this->makeShowtime($room, '2027-01-04 18:00');
        $other = $this->makeShowtime($farRoom, '2027-01-05 09:30');

        $this->makeShowtime($room, '2027-01-04 09:00');
        $this->makeShowtime($room, '2027-01-04 22:00', status: Showtime::STATUS_DRAFT);
        $this->makeShowtime($room, '2027-01-18 10:00');
        $hiddenRoom = $this->makeRoom(Cinema::query()->findOrFail($room->cinema_id), 'Phòng ẩn', status: 0);
        $this->makeShowtime($hiddenRoom, '2027-01-04 21:00');
        $hiddenCinema = $this->makeRoom($this->makeCinema('Rạp Đóng', $saigon, status: 0), 'Phòng 1');
        $this->makeShowtime($hiddenCinema, '2027-01-04 21:00');
        $otherMovie = Movie::query()->create(['duration' => 90, 'formats' => ['2D'], 'rating' => 'P', 'status' => 1]);
        Showtime::query()->create(['movie_id' => $otherMovie->id, 'room_id' => $room->id, 'format' => '2D', 'starts_at' => '2027-01-04 15:00', 'ends_at' => '2027-01-04 17:00', 'price' => 75000, 'status' => 1]);

        $response = $this->getJson(route('showtimes.movie', $this->movie))->assertOk();

        $response->assertJsonPath('dates', [
            ['date' => '2027-01-04', 'day' => '04', 'month' => '01', 'weekday' => 'T2'],
            ['date' => '2027-01-05', 'day' => '05', 'month' => '01', 'weekday' => 'T3'],
        ]);
        $this->assertSame(['18:00', '20:00', '09:30'], array_column($response->json('showtimes'), 'time'));
        $response->assertJsonPath('showtimes.1', [
            'id' => $evening->id,
            'date' => '2027-01-04',
            'time' => '20:00',
            'format' => '3D',
            'province_id' => $saigon->id,
            'province' => $saigon->name,
            'cinema_id' => $room->cinema_id,
            'cinema' => 'Rạp Gần',
            'address' => 'Số 1 Lê Lợi',
            'room' => 'Phòng 1',
            'url' => url('/dat-ve/'.$evening->code),
        ]);
        $response->assertJsonPath('showtimes.2.id', $other->id);
    }

    public function test_a_hidden_movie_has_no_showtimes_to_sell(): void
    {
        $this->getJson(route('showtimes.movie', $this->movie))->assertOk()->assertExactJson(['dates' => [], 'showtimes' => []]);

        $this->getJson(route('showtimes.movie', ['movie' => $this->movie, 'lang' => 'xx']))->assertUnprocessable();

        $this->movie->update(['status' => 0]);
        $this->getJson(route('showtimes.movie', $this->movie))->assertNotFound();
    }

    private function makeCinema(string $name, Province $province, ?string $address = null, int $status = 1): Cinema
    {
        $cinema = Cinema::query()->create(['province_id' => $province->id, 'status' => $status]);
        $cinema->descriptions()->create(['language_code' => 'vi', 'name' => $name, 'address' => $address]);

        return $cinema;
    }

    private function makeRoom(Cinema $cinema, string $name, int $status = 1): Room
    {
        $room = Room::query()->create(['cinema_id' => $cinema->id, 'formats' => ['2D', '3D'], 'status' => $status]);
        $room->descriptions()->create(['language_code' => 'vi', 'name' => $name]);

        return $room;
    }

    private function makeShowtime(Room $room, string $startsAt, string $format = '2D', int $status = Showtime::STATUS_PUBLISHED): Showtime
    {
        return Showtime::query()->create([
            'movie_id' => $this->movie->id,
            'room_id' => $room->id,
            'format' => $format,
            'starts_at' => $startsAt,
            'ends_at' => now()->parse($startsAt)->addMinutes(120),
            'price' => 75000,
            'status' => $status,
        ]);
    }
}
