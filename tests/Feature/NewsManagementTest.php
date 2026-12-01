<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\News;
use App\Models\User;
use App\Services\TranslatableService;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsManagementTest extends TestCase
{
    use RefreshDatabase;

    private Category $newsRoot;

    private Category $newsTopic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
        $service = app(TranslatableService::class);
        $this->newsRoot = $service->persist(new Category, ['parent_id' => 0, 'template' => 'news', 'details' => ['vi' => ['name' => 'Tin tức']]]);
        $this->newsTopic = $service->persist(new Category, ['parent_id' => $this->newsRoot->id, 'details' => ['vi' => ['name' => 'Sự kiện']]]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_news_has_no_price_and_is_labelled_tin_tuc(): void
    {
        $this->get(route('newsIndex'))->assertOk()->assertSeeText('Tin tức')->assertDontSeeText('Giá');
        $this->get(route('newsCreate'))->assertOk()->assertSeeText('Thêm bài viết')
            ->assertDontSee('name="price"', false)->assertDontSee('name="access_type"', false)
            ->assertSee('Sự kiện')->assertSee('name="details[vi][name]"', false)->assertSee('name="details[en][name]"', false);
    }

    public function test_admin_creates_edits_and_deletes_news_with_a_category(): void
    {
        $this->post(route('newsStore'), ['category_id' => $this->newsRoot->id, 'details' => ['vi' => ['name' => 'Bài một']]])
            ->assertSessionHasErrors('category_id');
        $this->post(route('newsStore'), ['details' => ['en' => ['name' => 'English only']]])
            ->assertSessionHasErrors('details.vi.name');

        $this->post(route('newsStore'), [
            'category_id' => $this->newsTopic->id,
            'details' => ['vi' => ['name' => 'Bài một', 'description' => '<p>Nội dung</p>'], 'en' => ['name' => 'Post one']],
        ])->assertRedirect(route('newsIndex'));

        $news = News::query()->sole();
        $this->assertSame($this->newsTopic->id, $news->category_id);
        $this->assertDatabaseHas('news_descriptions', ['record_id' => $news->id, 'language_code' => 'vi', 'slug' => 'bai-mot']);
        $this->get(route('newsIndex'))->assertOk()->assertSeeText('Bài một')->assertSeeText('Sự kiện');
        $this->get(route('newsEdit', $news))->assertOk()->assertSee('Bài một');

        $this->put(route('newsUpdate', $news), ['category_id' => '', 'details' => ['vi' => ['name' => 'Bài một sửa']]])
            ->assertRedirect(route('newsIndex'));
        $this->assertNull($news->refresh()->category_id);
        $this->assertDatabaseMissing('news_descriptions', ['record_id' => $news->id, 'language_code' => 'en']);

        $this->delete(route('newsDestroy', $news))->assertRedirect();
        $this->assertSoftDeleted($news);
        $this->get(route('newsTrash'))->assertOk()->assertSeeText('Bài một sửa');
        $this->patch(route('newsRestore', $news))->assertRedirect();
        $this->delete(route('newsDestroy', $news));
        $this->delete(route('newsForceDestroy', $news))->assertRedirect();
        $this->assertDatabaseMissing('news', ['id' => $news->id]);
        $this->assertDatabaseCount('news_descriptions', 0);
    }

    public function test_slug_gets_a_language_suffix_when_it_collides_with_the_main_language(): void
    {
        $this->post(route('newsStore'), ['details' => ['vi' => ['name' => 'Hello'], 'en' => ['name' => 'Hello']]]);

        $news = News::query()->sole();
        $this->assertSame('hello', $news->descriptions()->where('language_code', 'vi')->value('slug'));
        $this->assertSame('hello-en', $news->descriptions()->where('language_code', 'en')->value('slug'));
    }

    public function test_status_and_order_are_edited_from_the_list(): void
    {
        $this->post(route('newsStore'), ['details' => ['vi' => ['name' => 'A']]]);
        $this->post(route('newsStore'), ['details' => ['vi' => ['name' => 'B']]]);
        [$second, $first] = News::query()->orderBy('sort_order')->get()->all();

        $this->patch(route('newsUpdateSettings', $first), ['status' => 0], ['Accept' => 'application/json'])->assertOk()->assertJson(['saved' => true]);
        $this->assertSame(0, $first->refresh()->status);
        $this->patch(route('newsUpdateSettings', $first), ['status' => 5])->assertSessionHasErrors('status');

        $this->patch(route('newsReorder'), ['moved_id' => $first->id, 'target_id' => $second->id, 'place_after' => 0])->assertRedirect();
        $this->assertSame([$first->id, $second->id], News::query()->orderBy('sort_order')->pluck('id')->all());
    }

    public function test_disabled_languages_still_appear_in_the_admin_form(): void
    {
        \App\Models\Language::query()->where('code', 'en')->update(['status' => 0]);
        \App\Models\Language::forgetRegistry();

        $this->get(route('newsCreate'))->assertOk()->assertSee('name="details[en][name]"', false);
        $this->post(route('newsStore'), ['details' => ['vi' => ['name' => 'Tin'], 'en' => ['name' => 'News']]])->assertRedirect(route('newsIndex'));
        $this->assertDatabaseHas('news_descriptions', ['language_code' => 'en', 'name' => 'News']);
    }
}
