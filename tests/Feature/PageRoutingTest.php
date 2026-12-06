<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Language;
use App\Models\Movie;
use App\Models\News;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageRoutingTest extends TestCase
{
    use RefreshDatabase;

    private Category $newsPage;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
        $this->makePage('home', ['vi' => ['Trang chủ', 'trang-chu'], 'en' => ['Home', 'home']]);
        $this->newsPage = $this->makePage('news', ['vi' => ['Tin tức', 'tin-tuc'], 'en' => ['News', 'news']]);
    }

    public function test_home_is_slash_in_the_main_language_and_its_slug_in_the_others(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<html lang="vi">', false)
            ->assertSee('<link rel="alternate" hreflang="en" href="'.url('/home.html').'">', false);

        $this->get('/home.html')->assertOk()
            ->assertSee('<html lang="en">', false)
            ->assertSee('<link rel="alternate" hreflang="vi" href="'.url('/').'">', false);

        $this->get('/trang-chu.html')->assertRedirect('/')->assertStatus(301);
        $this->get('/en')->assertRedirect('/home.html')->assertStatus(301);
        $this->get('/vi')->assertNotFound();
    }

    public function test_a_category_page_takes_the_language_of_its_slug(): void
    {
        $promo = $this->makePage('news', ['vi' => ['Khuyến mãi', 'khuyen-mai']], parent: $this->newsPage);
        $this->makeNews($this->newsPage, ['vi' => ['Lịch chiếu Tết', 'lich-chieu-tet']]);
        $this->makeNews($promo, ['vi' => ['Giảm giá thứ Ba', 'giam-gia-thu-ba']]);

        $this->get('/tin-tuc.html')->assertOk()
            ->assertSee('<html lang="vi">', false)
            ->assertSeeText('Lịch chiếu Tết')
            ->assertSeeText('Giảm giá thứ Ba')
            ->assertSee('href="'.url('/tin-tuc/lich-chieu-tet.html').'"', false)
            ->assertSee('href="'.url('/khuyen-mai.html').'"', false)
            ->assertSee('hreflang="en" href="'.url('/news.html').'"', false);

        $this->get('/news.html')->assertOk()->assertSee('<html lang="en">', false)->assertSeeText('News');

        $this->get('/khuyen-mai.html')->assertOk()
            ->assertSeeText('Giảm giá thứ Ba')
            ->assertDontSeeText('Lịch chiếu Tết');
    }

    public function test_news_detail_lives_under_its_root_category_in_the_same_language(): void
    {
        $promo = $this->makePage('news', ['vi' => ['Khuyến mãi', 'khuyen-mai'], 'en' => ['Promotions', 'promotions']], parent: $this->newsPage);
        $this->makeNews($promo, ['vi' => ['Giảm giá thứ Ba', 'giam-gia-thu-ba'], 'en' => ['Tuesday deal', 'tuesday-deal']], '<p>Nội dung chi tiết</p>');

        $this->get('/tin-tuc/giam-gia-thu-ba.html')->assertOk()
            ->assertSee('<html lang="vi">', false)
            ->assertSee('<p>Nội dung chi tiết</p>', false)
            ->assertSee('hreflang="en" href="'.url('/news/tuesday-deal.html').'"', false);

        $this->get('/tin-tuc/tuesday-deal.html')->assertRedirect('/news/tuesday-deal.html')->assertStatus(301);
        $this->get('/news/tuesday-deal.html')->assertOk()->assertSee('<html lang="en">', false);

        $this->get('/khuyen-mai/giam-gia-thu-ba.html')->assertNotFound();
        $this->get('/tin-tuc/khong-ton-tai.html')->assertNotFound();
    }

    public function test_movie_detail_and_home_slide_link(): void
    {
        $this->makePage('movie', ['vi' => ['Phim', 'phim'], 'en' => ['Movies', 'movies']]);
        $movie = Movie::query()->create([
            'duration' => 120, 'formats' => ['2D', '3D'], 'rating' => 'T13', 'status' => 1,
            'director' => 'Hàm Trần', 'genres' => 'Kinh Dị', 'release_date' => '2026-12-04',
            'trailer_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5',
        ]);
        $movie->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim Hay', 'slug' => 'phim-hay', 'desc_short' => "Một người dẫn podcast tâm linh.\nDòng thứ hai."]);

        $this->get('/phim.html')->assertOk()
            ->assertSee('<div class="tab-item active">', false)
            ->assertSee('href="'.url('/phim/phim-hay.html').'"', false)
            ->assertSeeText('120 phút · T13 · 2D/3D')
            ->assertDontSee('pagination-area', false);
        $this->get('/phim/phim-hay.html')->assertOk()
            ->assertSeeText('Phim Hay')
            ->assertSeeInOrder(['Đạo diễn:', 'Hàm Trần', 'Thể loại:', 'Kinh Dị', 'Khởi chiếu:', '04/12/2026', 'Thời lượng:', '120 phút'])
            ->assertSeeText('T13 - '.Movie::RATINGS['T13'])
            ->assertSee("<p>Một người dẫn podcast tâm linh.<br />\nDòng thứ hai.</p>", false)
            ->assertSee('src="https://www.youtube.com/embed/dQw4w9WgXcQ"', false);

        $movie->update(['trailer_url' => 'không phải link youtube']);
        $this->get('/phim/phim-hay.html')->assertOk()->assertDontSee('<iframe', false)->assertDontSeeText('Trailer');

        $movie->update(['status' => 0]);
        $this->get('/phim/phim-hay.html')->assertNotFound();
    }

    public function test_unknown_hidden_and_closed_language_pages_are_not_found(): void
    {
        $this->get('/khong-co.html')->assertNotFound();

        $this->newsPage->update(['status' => 0]);
        $this->get('/tin-tuc.html')->assertNotFound();
        $this->newsPage->update(['status' => 1]);

        Language::query()->where('code', 'en')->update(['status' => 0]);
        Language::forgetRegistry();
        $this->get('/news.html')->assertNotFound();
        $this->get('/home.html')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('hreflang="en"', false);
    }

    /**
     * @param  array<string, array{0: string, 1: string}>  $names  code => [name, slug]
     */
    private function makePage(string $template, array $names, ?Category $parent = null): Category
    {
        $page = Category::query()->create(['parent_id' => $parent?->id ?? 0, 'template' => $parent ? null : $template, 'status' => 1]);

        foreach ($names as $code => [$name, $slug]) {
            $page->descriptions()->create(['language_code' => $code, 'name' => $name, 'slug' => $slug]);
        }

        return $page;
    }

    /**
     * @param  array<string, array{0: string, 1: string}>  $names  code => [name, slug]
     */
    private function makeNews(Category $category, array $names, ?string $body = null): News
    {
        $news = News::query()->create(['category_id' => $category->id, 'status' => 1]);

        foreach ($names as $code => [$name, $slug]) {
            $news->descriptions()->create(['language_code' => $code, 'name' => $name, 'slug' => $slug, 'description' => $body]);
        }

        return $news;
    }
}
