<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Home;
use App\Models\Movie;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class HomeSectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
    }

    public function test_the_four_fixed_sections_exist_with_a_name(): void
    {
        $this->assertSame(['banner', 'search', 'movies', 'news'], Home::query()->ordered()->pluck('template')->all());
        $this->assertSame('Tìm vé nhanh', Home::query()->where('template', 'search')->sole()->translatedName());

        $this->assertFalse(Route::has('homesCreate'));
        $this->assertFalse(Route::has('homesDestroy'));
    }

    public function test_admin_renames_reorders_and_hides_sections(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('homesIndex'))->assertOk()->assertSeeInOrder(['Banner', 'Tìm vé nhanh', 'Phim', 'Tin tức'])->assertSeeText('Danh sách phim');

        $movies = Home::query()->where('template', 'movies')->sole();
        $banner = Home::query()->where('template', 'banner')->sole();
        $search = Home::query()->where('template', 'search')->sole();

        $this->get(route('homesEdit', $movies))->assertOk();
        $this->put(route('homesUpdate', $movies), ['status' => 1, 'sort_order' => 2, 'details' => ['vi' => ['name' => 'Phim đang chiếu']]])
            ->assertSessionHasNoErrors();
        $this->patch(route('homesReorder'), ['moved_id' => $movies->id, 'target_id' => $banner->id, 'place_after' => 0])->assertRedirect();
        $this->patch(route('homesUpdateSettings', $search), ['status' => 0])->assertRedirect();

        $this->assertSame('Phim đang chiếu', $movies->refresh()->translatedName());
        $this->assertSame('movies', Home::query()->ordered()->value('template'));
        $this->assertSame('movies', $movies->template);
    }

    public function test_home_page_draws_visible_sections_in_admin_order(): void
    {
        Home::query()->where('template', 'search')->update(['status' => 0]);
        Home::query()->where('template', 'movies')->update(['sort_order' => -1]);
        Movie::query()->create(['duration' => 100, 'formats' => ['2D'], 'rating' => 'P', 'status' => 1])
            ->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim Một', 'slug' => 'phim-mot']);

        $this->get('/')->assertOk()
            ->assertDontSee('search-ticket-section', false)
            ->assertSeeInOrder(['movie-section', 'banner-section'], false);
    }

    public function test_home_banner_slides_link_to_their_movie(): void
    {
        $moviePage = Category::query()->create(['parent_id' => 0, 'template' => 'movie', 'status' => 1]);
        $moviePage->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim', 'slug' => 'phim']);

        $page = Category::query()->create(['parent_id' => 0, 'template' => 'home', 'status' => 1]);
        $movie = Movie::query()->create(['duration' => 120, 'formats' => ['2D'], 'rating' => 'P', 'status' => 1]);
        $movie->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim Hay', 'slug' => 'phim-hay']);

        foreach (['Slide một', 'Slide hai'] as $order => $name) {
            $banner = Banner::query()->create(['category_id' => $page->id, 'movie_id' => $movie->id, 'image' => 'x.jpg', 'status' => 1, 'sort_order' => $order]);
            $banner->descriptions()->create(['language_code' => 'vi', 'name' => $name, 'desc_short' => 'Mô tả '.$name]);
        }

        $this->get('/')->assertOk()
            ->assertSee('home-banner-slider owl-carousel', false)
            ->assertSeeInOrder(['Mô tả Slide một', 'Mô tả Slide hai'])
            ->assertSee('href="'.url('/phim/phim-hay.html').'"', false)
            ->assertSee('frontend/assets/css/custom.css', false)
            ->assertSee('frontend/assets/js/custom.js', false)
            ->assertDontSee('<style>', false);
    }

    public function test_movies_section_splits_visible_movies_into_now_showing_and_coming_soon(): void
    {
        $moviePage = Category::query()->create(['parent_id' => 0, 'template' => 'movie', 'status' => 1]);
        $moviePage->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim', 'slug' => 'phim']);

        $make = function (string $name, string $slug, ?string $releaseDate, int $status = 1): void {
            Movie::query()->create(['duration' => 110, 'formats' => ['2D', '3D'], 'rating' => 'T13', 'release_date' => $releaseDate, 'status' => $status])
                ->descriptions()->create(['language_code' => 'vi', 'name' => $name, 'slug' => $slug]);
        };
        $make('Phim Đang Chiếu', 'phim-dang-chieu', today()->subDays(3)->toDateString());
        $make('Phim Không Ngày', 'phim-khong-ngay', null);
        $make('Phim Sắp Chiếu', 'phim-sap-chieu', today()->addWeek()->toDateString());
        $make('Phim Bị Ẩn', 'phim-bi-an', today()->toDateString(), status: 0);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Đang chiếu', 'Sắp chiếu', 'alt="Phim Đang Chiếu"', 'alt="Phim Không Ngày"', 'alt="Phim Sắp Chiếu"'], false)
            ->assertSee('href="'.url('/phim/phim-dang-chieu.html').'"', false)
            ->assertSee('<p class="home-movie-meta">110 phút · 2D/3D</p>', false)
            ->assertDontSee('<h5 class="title m-0">', false)
            ->assertDontSee('Phim Bị Ẩn');
    }

    public function test_movies_section_hides_empty_tabs(): void
    {
        Movie::query()->create(['duration' => 90, 'formats' => ['2D'], 'rating' => 'P', 'release_date' => today()->toDateString(), 'status' => 1])
            ->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim Hôm Nay', 'slug' => 'phim-hom-nay']);

        $this->get('/')->assertOk()->assertSee('alt="Phim Hôm Nay"', false)->assertSeeText('Đang chiếu')->assertDontSeeText('Sắp chiếu');

        Movie::query()->delete();
        $this->get('/')->assertOk()->assertDontSee('movie-section', false);
    }
}
