<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Language;
use App\Models\User;
use App\Services\TranslatableService;
use Database\Seeders\LanguageSeeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class LanguageManagementTest extends TestCase
{
    use RefreshDatabase;

    private string $flagsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->flagsPath = 'testing-flags-'.uniqid();
        config(['admin.flags_path' => $this->flagsPath]);
        $this->seed(LanguageSeeder::class);
    }

    protected function tearDown(): void
    {
        (new Filesystem)->deleteDirectory(public_path($this->flagsPath));

        parent::tearDown();
    }

    private function signIn(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
    }

    public function test_only_permitted_admins_open_languages(): void
    {
        $this->get(route('languagesIndex'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['news']]))
            ->get(route('languagesIndex'))->assertForbidden();
        $this->actingAs(User::factory()->create(['is_admin' => true, 'permissions' => ['languages']]))
            ->get(route('languagesIndex'))->assertOk()->assertSeeText('Tiếng Việt')->assertSeeText('English');
    }

    public function test_admin_adds_and_edits_a_language(): void
    {
        $this->signIn();
        $this->get(route('languagesCreate'))->assertOk();

        $this->post(route('languagesStore'), ['name' => 'Japanese', 'code' => 'JA!'])->assertSessionHasErrors('code');
        $this->post(route('languagesStore'), ['name' => 'Another English', 'code' => 'en'])->assertSessionHasErrors('code');
        $this->post(route('languagesStore'), ['name' => 'Japanese', 'code' => 'ja', 'status' => 1])->assertRedirect(route('languagesIndex'));

        $japanese = Language::query()->where('code', 'ja')->firstOrFail();
        $this->assertTrue($japanese->status);
        $this->assertFalse($japanese->main_language);
        $this->assertSame(3, $japanese->sort_order);

        $this->get(route('languagesEdit', $japanese))->assertOk()->assertSee('Japanese');
        $this->put(route('languagesUpdate', $japanese), ['name' => '日本語', 'status' => 0])->assertRedirect(route('languagesIndex'));
        $this->assertSame('日本語', $japanese->refresh()->name);
        $this->assertFalse($japanese->status);
        $this->put(route('languagesUpdate', $japanese), ['name' => 'Japanese', 'code' => 'jp'])->assertSessionHasErrors('code');
        $this->assertSame('ja', $japanese->refresh()->code);
    }

    public function test_the_main_language_cannot_be_disabled_or_deleted(): void
    {
        $this->signIn();
        $main = Language::query()->where('code', 'vi')->firstOrFail();

        $this->patch(route('languagesUpdateSettings', $main), ['status' => 0], ['Accept' => 'application/json'])->assertUnprocessable();
        $this->patch(route('languagesUpdateSettings', $main), ['status' => 0])->assertSessionHasErrors('status');
        $this->assertTrue($main->refresh()->status);

        $this->put(route('languagesUpdate', $main), ['name' => 'Tiếng Việt', 'status' => 0, 'main_language' => 1])->assertRedirect(route('languagesIndex'));
        $this->assertTrue($main->refresh()->status);

        $this->put(route('languagesUpdate', $main), ['name' => 'Tiếng Việt', 'main_language' => 0])->assertSessionHasErrors('main_language');
        $this->assertTrue($main->refresh()->main_language);

        $this->delete(route('languagesDestroy', $main))->assertSessionHasErrors('language');
        $this->assertModelExists($main);
    }

    public function test_choosing_another_main_language_moves_the_flag_and_forces_it_on(): void
    {
        $this->signIn();
        $english = Language::query()->where('code', 'en')->firstOrFail();
        $english->update(['status' => false]);

        $this->put(route('languagesUpdate', $english), ['name' => 'English', 'main_language' => 1, 'status' => 0])->assertRedirect();

        $this->assertTrue($english->refresh()->main_language);
        $this->assertTrue($english->status);
        $this->assertFalse(Language::query()->where('code', 'vi')->firstOrFail()->main_language);
        $this->assertSame('en', Language::mainCode());
        $this->assertSame(1, Language::query()->where('main_language', true)->count());
    }

    public function test_a_language_without_content_can_be_deleted_but_one_with_content_cannot(): void
    {
        $this->signIn();
        $japanese = Language::query()->create(['name' => 'Japanese', 'code' => 'ja', 'status' => true, 'sort_order' => 3]);
        $korean = Language::query()->create(['name' => 'Korean', 'code' => 'ko', 'status' => true, 'sort_order' => 4]);
        app(TranslatableService::class)->persist(new Category, ['parent_id' => 0, 'details' => ['vi' => ['name' => 'Mục'], 'ja' => ['name' => '項目']]]);

        $this->delete(route('languagesDestroy', $japanese))->assertSessionHasErrors('language');
        $this->assertModelExists($japanese);
        $this->delete(route('languagesDestroy', $korean))->assertRedirect();
        $this->assertModelMissing($korean);
    }

    public function test_flags_are_chosen_from_or_uploaded_to_the_public_flags_folder(): void
    {
        $this->signIn();
        $this->post(route('languagesStore'), ['name' => 'Japanese', 'code' => 'ja', 'image' => '../etc/passwd'])->assertSessionHasErrors('image');
        $this->post(route('languagesStore'), ['name' => 'Japanese', 'code' => 'ja', 'flag_upload' => UploadedFile::fake()->create('flag.svg', 1, 'image/svg+xml')])
            ->assertSessionHasErrors('flag_upload');

        $this->post(route('languagesStore'), ['name' => 'Japanese', 'code' => 'ja', 'flag_upload' => UploadedFile::fake()->image('flag.png', 20, 14)])
            ->assertRedirect(route('languagesIndex'));
        $japanese = Language::query()->where('code', 'ja')->firstOrFail();
        $this->assertStringStartsWith('upload-ja-', $japanese->image);
        $this->assertFileExists(public_path($this->flagsPath.'/'.$japanese->image));

        $first = $japanese->image;
        $this->put(route('languagesUpdate', $japanese), ['name' => 'Japanese', 'status' => 1, 'flag_upload' => UploadedFile::fake()->image('new.png', 20, 14)])->assertRedirect();
        $this->assertNotSame($first, $japanese->refresh()->image);
        $this->assertFileDoesNotExist(public_path($this->flagsPath.'/'.$first));
        $this->assertFileExists(public_path($this->flagsPath.'/'.$japanese->image));
    }

    public function test_languages_are_reordered(): void
    {
        $this->signIn();
        $vietnamese = Language::query()->where('code', 'vi')->firstOrFail();
        $english = Language::query()->where('code', 'en')->firstOrFail();

        $this->patch(route('languagesReorder'), ['moved_id' => $english->id, 'target_id' => $vietnamese->id, 'place_after' => 0])->assertRedirect();

        $this->assertSame(['en', 'vi'], Language::backend()->keys()->all());
    }

    public function test_a_disabled_language_is_hidden_on_the_frontend_but_kept_in_the_admin(): void
    {
        $home = Category::query()->create(['parent_id' => 0, 'template' => 'home', 'status' => 1]);
        $home->descriptions()->createMany([
            ['language_code' => 'vi', 'name' => 'Trang chủ', 'slug' => 'trang-chu'],
            ['language_code' => 'en', 'name' => 'Home', 'slug' => 'home'],
        ]);

        $this->get('/')->assertOk()->assertSee('lang="vi"', false)->assertSee('hreflang="en"', false);
        $this->get('/home.html')->assertOk()->assertSee('lang="en"', false);
        $this->get('/vi')->assertNotFound();
        $this->get('/xx')->assertNotFound();

        $this->signIn();
        $english = Language::query()->where('code', 'en')->firstOrFail();
        $this->patch(route('languagesUpdateSettings', $english), ['status' => 0])->assertRedirect();

        $this->get('/home.html')->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('hreflang="en"', false);
        $this->get(route('newsCreate'))->assertOk()->assertSee('name="details[en][name]"', false);
        $this->assertSame(['vi', 'en'], Language::backend()->keys()->all());
        $this->assertSame(['vi'], Language::frontend()->keys()->all());
    }
}
