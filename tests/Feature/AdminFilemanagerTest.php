<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminFilemanagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_admin_can_sign_in_and_manage_images(): void
    {
        Storage::fake('public');
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        config(['cache.stores.filemanager' => ['driver' => 'array']]);

        $this->get(route('filemanagerIndex'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk();

        $member = User::factory()->create();
        $this->from(route('login'))->post(route('login.store'), [
            'email' => $member->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($member)->get(route('filemanagerIndex'))->assertForbidden();
        $this->get(route('dashboard'))->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('login'));

        $admin = User::factory()->create(['is_admin' => true]);
        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->post(route('filemanagerCreateFolder'), ['name' => 'Blog'])->assertStatus(303);
        $this->post(route('filemanagerUpload'), [
            'folder' => 'Blog',
            'image' => UploadedFile::fake()->image('photo.png', 40, 40),
        ])->assertStatus(303);
        $this->get(route('filemanagerIndex', ['folder' => 'Blog']))->assertOk()->assertSee('photo.png');
        $this->get(route('dashboard'))->assertOk()->assertViewHas('totals', ['images' => 1, 'folders' => 1]);
        $this->delete(route('filemanagerDeleteSelection'), [
            'folder' => 'Blog',
            'selected' => ['file' => ['photo.png']],
        ])->assertStatus(303);
        Storage::disk('public')->assertMissing('media/files/Blog/photo.png');

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
