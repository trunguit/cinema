<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_full_access_admins_can_open_account_management(): void
    {
        $this->get(route('accountsIndex'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get(route('accountsIndex'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['categories', 'news']]))
            ->get(route('accountsIndex'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true]))->get(route('accountsIndex'))->assertOk()->assertSeeText('Tài khoản quản trị');
    }

    public function test_admin_creates_a_limited_account_with_selected_modules(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)->get(route('accountsCreate'))->assertOk()->assertSeeText('Thêm tài khoản')->assertSeeText('Tin tức')->assertSeeText('Ngôn ngữ');
        $data = ['name' => 'Biên tập viên', 'email' => 'editor@example.com', 'password' => 'matkhau123', 'access' => 'limited',
            'permissions' => ['news', 'categories'], 'status' => 1];

        $this->post(route('accountsStore'), [...$data, 'password' => 'ngan'])->assertSessionHasErrors('password');
        $this->post(route('accountsStore'), [...$data, 'permissions' => []])->assertSessionHasErrors('permissions');
        $this->post(route('accountsStore'), [...$data, 'permissions' => ['unknown']])->assertSessionHasErrors('permissions.0');
        $this->post(route('accountsStore'), $data)->assertRedirect(route('accountsIndex'));
        $this->post(route('accountsStore'), $data)->assertSessionHasErrors('email');

        $editor = User::query()->where('email', 'editor@example.com')->firstOrFail();
        $this->assertTrue($editor->is_admin);
        $this->assertSame(['news', 'categories'], $editor->permissions);
        $this->assertTrue(Hash::check('matkhau123', $editor->password));
        $this->get(route('accountsIndex'))->assertSeeText('Biên tập viên')->assertSeeText('Tin tức, Danh mục');

        $this->post(route('accountsStore'), ['name' => 'Quản trị', 'email' => 'boss@example.com', 'password' => 'matkhau123', 'access' => 'full'])
            ->assertRedirect(route('accountsIndex'));
        $this->assertNull(User::query()->where('email', 'boss@example.com')->firstOrFail()->permissions);
    }

    public function test_limited_account_only_reaches_its_modules(): void
    {
        $editor = User::factory()->create(['is_admin' => true, 'permissions' => ['news']]);
        $this->actingAs($editor);

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('newsIndex'))->assertOk()
            ->assertSeeText('Tin tức')->assertDontSee(route('categoriesIndex', absolute: false), false)
            ->assertDontSee(route('accountsIndex', absolute: false), false);
        $this->get(route('categoriesIndex'))->assertForbidden();
        $this->get(route('languagesIndex'))->assertForbidden();
        $this->get(route('accountsIndex'))->assertForbidden();
    }

    public function test_dashboard_hides_sections_the_account_cannot_open(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['news']]));

        $this->get(route('dashboard'))->assertOk()->assertSeeText('Tin tức')->assertDontSeeText('Danh mục');
    }

    public function test_admin_updates_access_and_keeps_the_password_when_it_is_left_blank(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $editor = User::factory()->create(['is_admin' => true, 'permissions' => ['news'], 'password' => 'matkhau123']);
        $this->actingAs($admin)->get(route('accountsEdit', $editor))->assertOk()->assertSee($editor->email);

        $this->put(route('accountsUpdate', $editor), ['name' => 'Tên mới', 'email' => $editor->email, 'password' => '',
            'access' => 'limited', 'permissions' => ['categories'], 'status' => 0])->assertRedirect(route('accountsIndex'));

        $editor->refresh();
        $this->assertSame('Tên mới', $editor->name);
        $this->assertSame(['categories'], $editor->permissions);
        $this->assertFalse($editor->status);
        $this->assertTrue(Hash::check('matkhau123', $editor->password));
        $this->actingAs($editor)->get(route('newsIndex'))->assertForbidden();
    }

    public function test_admin_cannot_change_or_remove_their_own_access(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        $this->put(route('accountsUpdate', $admin), ['name' => 'Tên mới', 'email' => $admin->email, 'access' => 'limited',
            'permissions' => ['news'], 'status' => 0])->assertRedirect(route('accountsIndex'));
        $admin->refresh();
        $this->assertSame('Tên mới', $admin->name);
        $this->assertNull($admin->permissions);
        $this->assertNotFalse($admin->status);

        $this->patch(route('accountsUpdateStatus', $admin), ['status' => 0])->assertSessionHasErrors('account');
        $this->delete(route('accountsDestroy', $admin))->assertSessionHasErrors('account');
        $this->assertModelExists($admin);
    }

    public function test_admin_can_disable_and_delete_other_accounts(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $editor = User::factory()->create(['is_admin' => true, 'permissions' => ['news']]);
        $this->actingAs($admin);

        $this->patch(route('accountsUpdateStatus', $editor), ['status' => 0])->assertRedirect();
        $this->assertFalse($editor->fresh()->status);
        $this->actingAs($editor->fresh())->get(route('newsIndex'))->assertForbidden();

        $this->actingAs($admin)->delete(route('accountsDestroy', $editor))->assertRedirect();
        $this->assertModelMissing($editor);
    }

    public function test_disabled_accounts_cannot_sign_in(): void
    {
        $user = User::factory()->create(['is_admin' => true, 'status' => false, 'password' => 'matkhau123']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'matkhau123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $user->update(['status' => true]);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'matkhau123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }
}
