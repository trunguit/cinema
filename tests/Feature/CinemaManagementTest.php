<?php

namespace Tests\Feature;

use App\Models\Cinema;
use App\Models\Province;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CinemaManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
    }

    public function test_only_permitted_admins_open_the_module(): void
    {
        $this->get(route('cinemasIndex'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['unrelated']]))
            ->get(route('cinemasIndex'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('cinemasIndex'))->assertOk()->assertSeeText('Rạp chiếu phim');
    }

    public function test_admin_manages_a_record_with_translations(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('cinemasCreate'))->assertOk();

        $this->post(route('cinemasStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => ''], 'en' => ['name' => 'Only English']]])
            ->assertSessionHasErrors('details.vi.name');

        $this->post(route('cinemasStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => 'Mẫu thử'], 'en' => ['name' => 'Sample']]])
            ->assertRedirect(route('cinemasIndex'));

        $cinema = Cinema::query()->sole();
        $this->assertDatabaseHas('cinema_descriptions', ['record_id' => $cinema->id, 'language_code' => 'vi', 'slug' => 'mau-thu']);
        $this->assertDatabaseHas('cinema_descriptions', ['record_id' => $cinema->id, 'language_code' => 'en', 'slug' => 'sample']);
        $this->get(route('cinemasIndex', ['name' => 'Mẫu']))->assertOk()->assertSeeText('Mẫu thử');
        $this->get(route('cinemasEdit', $cinema))->assertOk()->assertSee('Mẫu thử');

        $this->put(route('cinemasUpdate', $cinema), [...$this->requiredFields(), 'status' => 0, 'sort_order' => 3, 'details' => ['vi' => ['name' => 'Mẫu mới']]])
            ->assertRedirect(route('cinemasIndex'));
        $this->assertSame(0, $cinema->refresh()->status);
        $this->assertSame(3, $cinema->sort_order);
        $this->assertDatabaseMissing('cinema_descriptions', ['record_id' => $cinema->id, 'language_code' => 'en']);

        $this->patch(route('cinemasUpdateSettings', $cinema), ['status' => 1])->assertRedirect();
        $this->assertSame(1, $cinema->refresh()->status);
    }

    public function test_record_moves_to_trash_and_comes_back_or_is_deleted_for_good(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('cinemasStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => 'Cần xóa']]]);
        $cinema = Cinema::query()->sole();

        $this->delete(route('cinemasDestroy', $cinema))->assertRedirect();
        $this->assertSoftDeleted($cinema);
        $this->get(route('cinemasTrash'))->assertOk()->assertSeeText('Cần xóa');
        $this->get(route('cinemasEdit', $cinema))->assertNotFound();

        $this->patch(route('cinemasRestore', $cinema))->assertRedirect();
        $this->assertNotSoftDeleted($cinema);

        $this->delete(route('cinemasForceDestroy', $cinema))->assertNotFound();
        $this->delete(route('cinemasDestroy', $cinema));
        $this->delete(route('cinemasForceDestroy', $cinema))->assertRedirect();
        $this->assertDatabaseMissing('cinemas', ['id' => $cinema->id]);
        $this->assertDatabaseCount('cinema_descriptions', 0);
    }

    public function test_records_can_be_reordered(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['Một', 'Hai', 'Ba'] as $name) {
            $this->post(route('cinemasStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => $name]]]);
        }

        $ids = Cinema::query()->orderBy('sort_order')->pluck('id')->all();
        $this->patch(route('cinemasReorder'), ['moved_id' => $ids[2], 'target_id' => $ids[0], 'place_after' => 0])->assertRedirect();

        $this->assertSame([$ids[2], $ids[0], $ids[1]], Cinema::query()->orderBy('sort_order')->pluck('id')->all());
    }

    public function test_cinema_belongs_to_one_of_the_34_provinces_and_keeps_its_address(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->assertSame(34, Province::query()->count());
        $danang = Province::query()->where('slug', 'da-nang')->sole();

        $this->get(route('cinemasCreate'))->assertOk()->assertSee('Hồ Chí Minh')->assertSee('Cà Mau');
        $this->post(route('cinemasStore'), ['details' => ['vi' => ['name' => 'Rạp Sông Hàn']]])->assertSessionHasErrors('province_id');
        $this->post(route('cinemasStore'), ['province_id' => 999, 'details' => ['vi' => ['name' => 'Rạp Sông Hàn']]])->assertSessionHasErrors('province_id');

        $this->post(route('cinemasStore'), [
            'province_id' => $danang->id,
            'details' => ['vi' => ['name' => 'Rạp Sông Hàn', 'address' => '12 Bạch Đằng']],
        ])->assertSessionHasNoErrors();

        $cinema = Cinema::query()->sole();
        $this->assertSame($danang->id, $cinema->province_id);
        $this->assertDatabaseHas('cinema_descriptions', ['record_id' => $cinema->id, 'address' => '12 Bạch Đằng']);
        $this->get(route('cinemasIndex'))->assertOk()->assertSeeText('Đà Nẵng')->assertSeeText('12 Bạch Đằng');
    }

    /**
     * Settings every cinema must have besides its name.
     *
     * @return array<string, mixed>
     */
    private function requiredFields(): array
    {
        return ['province_id' => Province::query()->where('slug', 'ho-chi-minh')->value('id')];
    }
}
