<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
    }

    public function test_only_permitted_admins_open_the_module(): void
    {
        $this->get(route('productsIndex'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['unrelated']]))
            ->get(route('productsIndex'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('productsIndex'))->assertOk()->assertSeeText('Sản phẩm');
    }

    public function test_admin_manages_a_record_with_translations(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('productsCreate'))->assertOk();

        $this->post(route('productsStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => ''], 'en' => ['name' => 'Only English']]])
            ->assertSessionHasErrors('details.vi.name');

        $this->post(route('productsStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => 'Mẫu thử'], 'en' => ['name' => 'Sample']]])
            ->assertRedirect(route('productsIndex'));

        $product = Product::query()->sole();
        $this->assertDatabaseHas('product_descriptions', ['record_id' => $product->id, 'language_code' => 'vi', 'slug' => 'mau-thu']);
        $this->assertDatabaseHas('product_descriptions', ['record_id' => $product->id, 'language_code' => 'en', 'slug' => 'sample']);
        $this->get(route('productsIndex', ['name' => 'Mẫu']))->assertOk()->assertSeeText('Mẫu thử');
        $this->get(route('productsEdit', $product))->assertOk()->assertSee('Mẫu thử');

        $this->put(route('productsUpdate', $product), [...$this->requiredFields(), 'status' => 0, 'sort_order' => 3, 'details' => ['vi' => ['name' => 'Mẫu mới']]])
            ->assertRedirect(route('productsIndex'));
        $this->assertSame(0, $product->refresh()->status);
        $this->assertSame(3, $product->sort_order);
        $this->assertDatabaseMissing('product_descriptions', ['record_id' => $product->id, 'language_code' => 'en']);

        $this->patch(route('productsUpdateSettings', $product), ['status' => 1])->assertRedirect();
        $this->assertSame(1, $product->refresh()->status);
    }

    public function test_record_moves_to_trash_and_comes_back_or_is_deleted_for_good(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('productsStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => 'Cần xóa']]]);
        $product = Product::query()->sole();

        $this->delete(route('productsDestroy', $product))->assertRedirect();
        $this->assertSoftDeleted($product);
        $this->get(route('productsTrash'))->assertOk()->assertSeeText('Cần xóa');
        $this->get(route('productsEdit', $product))->assertNotFound();

        $this->patch(route('productsRestore', $product))->assertRedirect();
        $this->assertNotSoftDeleted($product);

        $this->delete(route('productsForceDestroy', $product))->assertNotFound();
        $this->delete(route('productsDestroy', $product));
        $this->delete(route('productsForceDestroy', $product))->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseCount('product_descriptions', 0);
    }

    public function test_records_can_be_reordered(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['Một', 'Hai', 'Ba'] as $name) {
            $this->post(route('productsStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => $name]]]);
        }

        $ids = Product::query()->orderBy('sort_order')->pluck('id')->all();
        $this->patch(route('productsReorder'), ['moved_id' => $ids[2], 'target_id' => $ids[0], 'place_after' => 0])->assertRedirect();

        $this->assertSame([$ids[2], $ids[0], $ids[1]], Product::query()->orderBy('sort_order')->pluck('id')->all());
    }

    /**
     * Settings every product must have besides its name.
     *
     * @return array<string, mixed>
     */
    private function requiredFields(): array
    {
        return ['price' => 45000];
    }
}
