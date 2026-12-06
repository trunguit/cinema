<?php

namespace Tests\Feature;

use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

class MakeAdminCommandTest extends TestCase
{
    private string $root;

    private Filesystem $files;

    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem;
        $this->root = sys_get_temp_dir().'/make-admin-'.uniqid();
        $this->files->copyDirectory(base_path('stubs'), $this->root.'/stubs');
        $this->files->ensureDirectoryExists($this->root.'/routes');
        $this->files->ensureDirectoryExists($this->root.'/config');
        $this->files->copy(base_path('routes/web.php'), $this->root.'/routes/web.php');
        $this->files->copy(base_path('config/admin.php'), $this->root.'/config/admin.php');
        $this->app->setBasePath($this->root);
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_it_generates_every_file_of_a_module_and_registers_it(): void
    {
        $this->artisan('make:admin', ['name' => 'Promotion', '--label' => 'Khuyến mãi', '--item' => 'khuyến mãi'])->assertSuccessful();

        foreach ([
            'app/Models/Promotion.php',
            'app/Models/PromotionDescription.php',
            'app/Services/PromotionService.php',
            'app/Http/Controllers/Backend/PromotionController.php',
            'resources/views/backend/promotions/index.blade.php',
            'resources/views/backend/promotions/form.blade.php',
            'tests/Feature/PromotionManagementTest.php',
        ] as $file) {
            $this->assertFileExists($this->root.'/'.$file);
        }

        $migration = glob($this->root.'/database/migrations/*_create_promotions_tables.php');
        $this->assertCount(1, $migration);
        $this->assertStringContainsString("Schema::create('promotion_descriptions'", $this->files->get($migration[0]));

        $controller = $this->files->get($this->root.'/app/Http/Controllers/Backend/PromotionController.php');
        $this->assertStringContainsString("protected string \$module = 'promotions';", $controller);
        $this->assertStringContainsString("protected string \$label = 'Khuyến mãi';", $controller);
        $this->assertStringContainsString('protected bool $seo = true;', $controller);

        $routes = $this->files->get($this->root.'/routes/web.php');
        $this->assertStringContainsString("Route::adminResource('promotions', \\App\\Http\\Controllers\\Backend\\PromotionController::class, 'promotions');\n// make:admin:routes", $routes);

        $config = $this->files->get($this->root.'/config/admin.php');
        $this->assertStringContainsString("'promotions' => [", $config);
        $this->assertStringContainsString("'route' => 'promotionsIndex'", $config);
        $this->assertStringContainsString('// make:admin:modules', $config);

        foreach ($this->files->allFiles($this->root) as $file) {
            if ($file->getExtension() === 'php') {
                $this->assertIsArray(token_get_all($file->getContents(), TOKEN_PARSE), $file->getPathname());
            }
        }
    }

    public function test_it_refuses_to_overwrite_without_force(): void
    {
        $this->artisan('make:admin', ['name' => 'Promotion'])->assertSuccessful();
        $this->artisan('make:admin', ['name' => 'Promotion'])->assertFailed();
        $this->artisan('make:admin', ['name' => 'Promotion', '--force' => true])->assertSuccessful();

        $this->assertSame(1, substr_count($this->files->get($this->root.'/routes/web.php'), "adminResource('promotions'"));
        $this->assertSame(1, substr_count($this->files->get($this->root.'/config/admin.php'), "'promotions' => ["));
    }

    public function test_template_option_registers_only_the_fixed_record_actions(): void
    {
        $this->artisan('make:admin', ['name' => 'Slide', '--template' => true, '--no-seo' => true])->assertSuccessful();

        $this->assertStringContainsString(
            "'slides', only: ['index', 'reorder', 'edit', 'update', 'settings']);",
            $this->files->get($this->root.'/routes/web.php'),
        );
        $this->assertStringContainsString('protected bool $seo = false;', $this->files->get($this->root.'/app/Http/Controllers/Backend/SlideController.php'));
        $this->assertStringContainsString('template module', $this->files->get($this->root.'/tests/Feature/SlideManagementTest.php'));
    }

    public function test_it_rejects_an_invalid_name(): void
    {
        $this->artisan('make:admin', ['name' => '1 bad name'])->assertFailed();
    }
}
