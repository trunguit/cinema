<?php

namespace Tests\Feature;

use App\Models\Home;
use App\Models\User;
use App\Services\HomeService;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Trang chủ is a template module: its records are created by a seeder or
 * migration, and the admin only edits, orders and shows or hides them.
 */
class HomeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_admin_can_edit_a_fixed_record_but_not_add_or_delete_it(): void
    {
        $home = app(HomeService::class)->persist(new Home, ['details' => ['vi' => ['name' => 'Khối cố định']]]);

        $this->get(route('homesIndex'))->assertOk()->assertSeeText('Khối cố định');
        $this->get(route('homesEdit', $home))->assertOk()->assertSee('Khối cố định');
        $this->put(route('homesUpdate', $home), ['details' => ['vi' => ['name' => 'Khối đã sửa']]])
            ->assertRedirect(route('homesIndex'));
        $this->assertDatabaseHas('home_descriptions', ['record_id' => $home->id, 'name' => 'Khối đã sửa']);

        $this->patch(route('homesUpdateSettings', $home), ['status' => 0])->assertRedirect();
        $this->assertSame(0, $home->refresh()->status);

        $this->assertFalse(Route::has('homesCreate'));
        $this->assertFalse(Route::has('homesDestroy'));
    }
}
