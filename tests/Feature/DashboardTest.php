<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\LanguageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_module_totals_with_a_link_to_the_homepage(): void
    {
        Storage::fake('public');
        config(['cache.stores.filemanager' => ['driver' => 'array']]);
        $this->seed(LanguageSeeder::class);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get(route('dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('dashboard'))->assertOk()
            ->assertSeeTextInOrder(['Nội dung', 'Danh mục', 'Tin tức'])
            ->assertSeeText('Mở trang chủ')
            ->assertSee('href="'.route('home', absolute: false).'"', false);
    }
}
