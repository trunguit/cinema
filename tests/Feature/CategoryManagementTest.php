<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\News;
use App\Models\User;
use App\Services\TranslatableService;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
    }

    public function test_admin_can_manage_a_category_with_a_template(): void
    {
        $this->get(route('categoriesIndex'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('categoriesCreate'))->assertOk();

        $data = [
            'template' => 'news',
            'details' => ['vi' => ['name' => 'Tin tức'], 'en' => ['name' => 'News']],
        ];

        $this->post(route('categoriesStore'), [...$data, 'template' => 'unknown'])->assertSessionHasErrors('template');
        $this->post(route('categoriesStore'), $data)->assertRedirect(route('categoriesIndex'));
        $category = Category::query()->sole();
        $this->assertSame('news', $category->template);
        $this->assertSame(0, $category->parent_id);
        $this->assertDatabaseHas('category_descriptions', ['record_id' => $category->id, 'slug' => 'tin-tuc']);
        $this->get(route('categoriesIndex', ['name' => 'Tin tức']))->assertOk()->assertSee('news');
        $this->get(route('categoriesEdit', $category))->assertOk()->assertSee('Tin tức');

        $data['template'] = '';
        $this->put(route('categoriesUpdate', $category), $data)->assertRedirect(route('categoriesIndex'));
        $this->assertNull($category->refresh()->template);

        $this->delete(route('categoriesDestroy', $category))->assertRedirect();
        $this->assertSoftDeleted($category);
        $this->get(route('categoriesTrash'))->assertOk()->assertSeeText('Tin tức');
        $this->patch(route('categoriesRestore', $category))->assertRedirect();
        $this->delete(route('categoriesDestroy', $category))->assertRedirect();
        $this->delete(route('categoriesForceDestroy', $category))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseCount('category_descriptions', 0);
    }

    public function test_children_belong_to_their_parent_and_block_its_permanent_delete(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $parent = app(TranslatableService::class)->persist(new Category(['parent_id' => 0]), ['parent_id' => 0, 'details' => ['vi' => ['name' => 'Cha']]]);

        $this->get(route('categoriesIndex', ['filter_parent' => 999]))->assertNotFound();
        $this->get(route('categoriesCreate', ['filter_parent' => $parent->id]))->assertOk();
        $this->post(route('categoriesStore', ['filter_parent' => $parent->id]), ['details' => ['vi' => ['name' => 'Nhánh']]])
            ->assertRedirect(route('categoriesIndex', ['filter_parent' => $parent->id]));

        $child = Category::query()->where('parent_id', $parent->id)->sole();
        $this->get(route('categoriesIndex', ['filter_parent' => $parent->id]))->assertOk()->assertSeeText('Nhánh')->assertSeeText('Cha');
        $this->get(route('categoriesIndex'))->assertOk()->assertDontSeeText('Nhánh');

        $this->delete(route('categoriesDestroy', $parent));
        $this->delete(route('categoriesForceDestroy', $parent))->assertSessionHasErrors('forceDestroy');
        $this->assertModelExists($parent);

        $this->delete(route('categoriesDestroy', $child));
        $this->delete(route('categoriesForceDestroy', $child))->assertRedirect();
        $this->delete(route('categoriesForceDestroy', $parent))->assertRedirect();
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_a_category_used_by_news_cannot_be_deleted_for_good(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $category = app(TranslatableService::class)->persist(new Category, ['parent_id' => 0, 'details' => ['vi' => ['name' => 'Mục']]]);
        News::query()->create(['category_id' => $category->id]);

        $this->delete(route('categoriesDestroy', $category));
        $this->delete(route('categoriesForceDestroy', $category))->assertSessionHasErrors('forceDestroy');
        $this->assertModelExists($category);
    }
}
