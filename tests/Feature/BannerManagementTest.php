<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Movie;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BannerManagementTest extends TestCase
{
    use RefreshDatabase;

    private Category $homePage;

    private Category $newsPage;

    private Movie $movie;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
        $this->homePage = $this->makePage('Trang chủ', 'home');
        $this->newsPage = $this->makePage('Tin tức', 'news');
        $this->movie = Movie::query()->create(['duration' => 120, 'formats' => ['2D'], 'rating' => 'P', 'status' => 1]);
        $this->movie->descriptions()->create(['language_code' => 'vi', 'name' => 'Phim Hay', 'slug' => 'phim-hay']);
    }

    public function test_only_permitted_admins_open_the_module(): void
    {
        $this->get(route('bannersIndex'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['movies']]))
            ->get(route('bannersIndex'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('bannersIndex'))->assertOk()->assertSeeText('Banner');
    }

    public function test_home_page_banners_form_a_slider_and_each_needs_a_movie(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('bannersCreate', ['category_id' => $this->homePage->id]))->assertOk()->assertSee('Phim Hay');

        $this->post(route('bannersStore'), $this->payload($this->homePage, 'Không phim'))->assertSessionHasErrors('movie_id');
        $this->post(route('bannersStore'), $this->payload($this->homePage, 'Slide 1', $this->movie->id))->assertSessionHasNoErrors();
        $this->post(route('bannersStore'), $this->payload($this->homePage, 'Slide 2', $this->movie->id))->assertSessionHasNoErrors();

        $this->assertSame(2, Banner::query()->ofCategory($this->homePage->id)->count());
        $this->assertSame($this->movie->id, Banner::query()->firstOrFail()->movie_id);
    }

    public function test_other_pages_have_a_single_banner_without_link(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->post(route('bannersStore'), $this->payload($this->newsPage, 'Có phim', $this->movie->id))->assertSessionHasErrors('movie_id');
        $this->post(route('bannersStore'), $this->payload($this->newsPage, 'Banner tin'))->assertSessionHasNoErrors();
        $this->post(route('bannersStore'), $this->payload($this->newsPage, 'Banner thứ hai'))->assertSessionHasErrors('category_id');

        $banner = Banner::query()->sole();
        $this->assertNull($banner->movie_id);
        $this->put(route('bannersUpdate', $banner), $this->payload($this->newsPage, 'Banner tin mới'))->assertSessionHasNoErrors();
        $this->assertSame('Banner tin mới', $banner->refresh()->translatedName());
    }

    public function test_a_trashed_single_banner_cannot_come_back_over_a_new_one(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('bannersStore'), $this->payload($this->newsPage, 'Cũ'));
        $old = Banner::query()->sole();

        $this->delete(route('bannersDestroy', $old));
        $this->post(route('bannersStore'), $this->payload($this->newsPage, 'Mới'))->assertSessionHasNoErrors();

        $this->patch(route('bannersRestore', $old))->assertSessionHasErrors('category_id');
        $this->assertSoftDeleted($old);
    }

    public function test_banner_needs_an_image_and_a_root_page(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $child = Category::query()->create(['parent_id' => $this->newsPage->id, 'status' => 1]);

        $this->post(route('bannersStore'), [...$this->payload($this->newsPage, 'Không ảnh'), 'image' => ''])->assertSessionHasErrors('image');
        $this->post(route('bannersStore'), $this->payload($child, 'Danh mục con'))->assertSessionHasErrors('category_id');
        $this->assertDatabaseCount('banners', 0);
    }

    public function test_list_is_filtered_by_page_and_pages_with_banners_cannot_be_purged(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('bannersStore'), $this->payload($this->homePage, 'Slide trang chủ', $this->movie->id));
        $this->post(route('bannersStore'), $this->payload($this->newsPage, 'Banner tin'));

        $this->get(route('bannersIndex', ['category_id' => $this->newsPage->id]))->assertOk()
            ->assertSeeText('Banner tin')->assertDontSeeText('Slide trang chủ');

        $this->delete(route('categoriesDestroy', $this->newsPage));
        $this->delete(route('categoriesForceDestroy', $this->newsPage))->assertSessionHasErrors('forceDestroy');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(Category $page, string $name, ?int $movieId = null): array
    {
        return [
            'category_id' => $page->id,
            'movie_id' => $movieId,
            'image' => 'banner/'.str($name)->slug().'.jpg',
            'status' => 1,
            'sort_order' => 0,
            'details' => ['vi' => ['name' => $name, 'desc_short' => 'Mô tả '.$name]],
        ];
    }

    private function makePage(string $name, string $template): Category
    {
        $page = Category::query()->create(['parent_id' => 0, 'template' => $template, 'status' => 1]);
        $page->descriptions()->create(['language_code' => 'vi', 'name' => $name, 'slug' => str($name)->slug()]);

        return $page;
    }
}
