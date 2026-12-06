<?php

namespace Tests\Feature;

use App\Models\Movie;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MovieManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
    }

    public function test_only_permitted_admins_open_the_module(): void
    {
        $this->get(route('moviesIndex'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['unrelated']]))
            ->get(route('moviesIndex'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('moviesIndex'))->assertOk()->assertSeeText('Phim');
    }

    public function test_admin_manages_a_record_with_translations(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('moviesCreate'))->assertOk();

        $this->post(route('moviesStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => ''], 'en' => ['name' => 'Only English']]])
            ->assertSessionHasErrors('details.vi.name');

        $this->post(route('moviesStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => 'Mẫu thử'], 'en' => ['name' => 'Sample']]])
            ->assertRedirect(route('moviesIndex'));

        $movie = Movie::query()->sole();
        $this->assertDatabaseHas('movie_descriptions', ['record_id' => $movie->id, 'language_code' => 'vi', 'slug' => 'mau-thu']);
        $this->assertDatabaseHas('movie_descriptions', ['record_id' => $movie->id, 'language_code' => 'en', 'slug' => 'sample']);
        $this->get(route('moviesIndex', ['name' => 'Mẫu']))->assertOk()->assertSeeText('Mẫu thử');
        $this->get(route('moviesEdit', $movie))->assertOk()->assertSee('Mẫu thử');

        $this->put(route('moviesUpdate', $movie), [...$this->requiredFields(), 'status' => 0, 'sort_order' => 3, 'details' => ['vi' => ['name' => 'Mẫu mới']]])
            ->assertRedirect(route('moviesIndex'));
        $this->assertSame(0, $movie->refresh()->status);
        $this->assertSame(3, $movie->sort_order);
        $this->assertDatabaseMissing('movie_descriptions', ['record_id' => $movie->id, 'language_code' => 'en']);

        $this->patch(route('moviesUpdateSettings', $movie), ['status' => 1])->assertRedirect();
        $this->assertSame(1, $movie->refresh()->status);
    }

    public function test_record_moves_to_trash_and_comes_back_or_is_deleted_for_good(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->post(route('moviesStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => 'Cần xóa']]]);
        $movie = Movie::query()->sole();

        $this->delete(route('moviesDestroy', $movie))->assertRedirect();
        $this->assertSoftDeleted($movie);
        $this->get(route('moviesTrash'))->assertOk()->assertSeeText('Cần xóa');
        $this->get(route('moviesEdit', $movie))->assertNotFound();

        $this->patch(route('moviesRestore', $movie))->assertRedirect();
        $this->assertNotSoftDeleted($movie);

        $this->delete(route('moviesForceDestroy', $movie))->assertNotFound();
        $this->delete(route('moviesDestroy', $movie));
        $this->delete(route('moviesForceDestroy', $movie))->assertRedirect();
        $this->assertDatabaseMissing('movies', ['id' => $movie->id]);
        $this->assertDatabaseCount('movie_descriptions', 0);
    }

    public function test_records_can_be_reordered(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach (['Một', 'Hai', 'Ba'] as $name) {
            $this->post(route('moviesStore'), [...$this->requiredFields(), 'details' => ['vi' => ['name' => $name]]]);
        }

        $ids = Movie::query()->orderBy('sort_order')->pluck('id')->all();
        $this->patch(route('moviesReorder'), ['moved_id' => $ids[2], 'target_id' => $ids[0], 'place_after' => 0])->assertRedirect();

        $this->assertSame([$ids[2], $ids[0], $ids[1]], Movie::query()->orderBy('sort_order')->pluck('id')->all());
    }

    /**
     * Settings every movie must have besides its name.
     *
     * @return array<string, mixed>
     */
    private function requiredFields(): array
    {
        return ['release_date' => '2027-01-01', 'duration' => 120, 'rating' => 'P', 'formats' => ['2D']];
    }
}
