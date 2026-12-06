<?php

namespace Tests\Feature;

use App\Admin\AdminMenu;
use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(LanguageSeeder::class);
    }

    public function test_grouped_modules_are_listed_inside_their_group_in_place_of_the_first_one(): void
    {
        $entries = collect(AdminMenu::for(User::factory()->create(['is_admin' => true])));
        $group = $entries->firstWhere('key', 'cinema_management');

        $this->assertSame('group', $group['type']);
        $this->assertSame('Quản lý rạp', $group['label']);
        $this->assertSame($this->groupMembers(), array_keys($group['modules']));
        $this->assertSame(1, $entries->where('type', 'group')->count());
        $this->assertNull($entries->firstWhere('key', 'rooms'));
        $this->assertNotNull($entries->firstWhere('key', 'news'));
    }

    public function test_group_keeps_only_permitted_modules_and_disappears_without_any(): void
    {
        $roomsOnly = collect(AdminMenu::for(User::factory()->create(['is_admin' => true, 'permissions' => ['rooms', 'news']])));
        $this->assertSame(['rooms'], array_keys($roomsOnly->firstWhere('key', 'cinema_management')['modules']));

        $noCinema = collect(AdminMenu::for(User::factory()->create(['is_admin' => true, 'permissions' => ['news']])));
        $this->assertNull($noCinema->firstWhere('key', 'cinema_management'));
        $this->assertSame(['news'], $noCinema->pluck('key')->all());
    }

    public function test_sidebar_opens_the_group_of_the_current_page(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->get(route('roomsIndex'))->assertOk()
            ->assertSee('id="desktop-group-cinema_management"', false)
            ->assertSee('id="mobile-group-cinema_management"', false)
            ->assertSee('aria-controls="desktop-group-cinema_management"', false)
            ->assertSeeInOrder(['Quản lý rạp', ...collect(config('admin.modules'))->only($this->groupMembers())->pluck('label')->all()])
            ->assertDontSee('data-nav-menu class="mt-1 flex flex-col gap-0.5 hidden"', false);

        $this->get(route('newsIndex'))->assertOk()
            ->assertSee('aria-expanded="false" aria-controls="desktop-group-cinema_management"', false);
    }

    /**
     * Modules of the "Quản lý rạp" group, in config order.
     *
     * @return list<string>
     */
    private function groupMembers(): array
    {
        return collect(config('admin.modules'))->where('group', 'cinema_management')->keys()->all();
    }
}
