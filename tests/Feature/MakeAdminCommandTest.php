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
        $this->artisan('make:admin', ['name' => 'Product', '--label' => 'Sản phẩm', '--item' => 'sản phẩm'])->assertSuccessful();

        foreach ([
            'app/Models/Product.php',
            'app/Models/ProductDescription.php',
            'app/Services/ProductService.php',
            'app/Http/Controllers/Backend/ProductController.php',
            'resources/views/backend/products/index.blade.php',
            'resources/views/backend/products/form.blade.php',
            'tests/Feature/ProductManagementTest.php',
        ] as $file) {
            $this->assertFileExists($this->root.'/'.$file);
        }

        $migration = glob($this->root.'/database/migrations/*_create_products_tables.php');
        $this->assertCount(1, $migration);
        $this->assertStringContainsString("Schema::create('product_descriptions'", $this->files->get($migration[0]));

        $controller = $this->files->get($this->root.'/app/Http/Controllers/Backend/ProductController.php');
        $this->assertStringContainsString("protected string \$module = 'products';", $controller);
        $this->assertStringContainsString("protected string \$label = 'Sản phẩm';", $controller);
        $this->assertStringContainsString('protected bool $seo = true;', $controller);

        $routes = $this->files->get($this->root.'/routes/web.php');
        $this->assertStringContainsString("Route::adminResource('products', \\App\\Http\\Controllers\\Backend\\ProductController::class, 'products');\n// make:admin:routes", $routes);

        $config = $this->files->get($this->root.'/config/admin.php');
        $this->assertStringContainsString("'products' => [", $config);
        $this->assertStringContainsString("'route' => 'productsIndex'", $config);
        $this->assertStringContainsString('// make:admin:modules', $config);

        foreach ($this->files->allFiles($this->root) as $file) {
            if ($file->getExtension() === 'php') {
                $this->assertIsArray(token_get_all($file->getContents(), TOKEN_PARSE), $file->getPathname());
            }
        }
    }

    public function test_it_refuses_to_overwrite_without_force(): void
    {
        $this->artisan('make:admin', ['name' => 'Product'])->assertSuccessful();
        $this->artisan('make:admin', ['name' => 'Product'])->assertFailed();
        $this->artisan('make:admin', ['name' => 'Product', '--force' => true])->assertSuccessful();

        $this->assertSame(1, substr_count($this->files->get($this->root.'/routes/web.php'), "adminResource('products'"));
        $this->assertSame(1, substr_count($this->files->get($this->root.'/config/admin.php'), "'products' => ["));
    }

    public function test_template_option_registers_only_the_fixed_record_actions(): void
    {
        $this->artisan('make:admin', ['name' => 'Banner', '--template' => true, '--no-seo' => true])->assertSuccessful();

        $this->assertStringContainsString(
            "'banners', only: ['index', 'reorder', 'edit', 'update', 'settings']);",
            $this->files->get($this->root.'/routes/web.php'),
        );
        $this->assertStringContainsString('protected bool $seo = false;', $this->files->get($this->root.'/app/Http/Controllers/Backend/BannerController.php'));
        $this->assertStringContainsString('template module', $this->files->get($this->root.'/tests/Feature/BannerManagementTest.php'));
    }

    public function test_it_rejects_an_invalid_name(): void
    {
        $this->artisan('make:admin', ['name' => '1 bad name'])->assertFailed();
    }
}
