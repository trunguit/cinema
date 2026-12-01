<?php

namespace App\Admin\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Generates a complete admin module: migration, models, service, controller,
 * views, test, route and registry entry.
 *
 *     php artisan make:admin Product --label="Sản phẩm" --item="sản phẩm"
 *     php artisan make:admin Banner --template     (fixed records: edit, order and status only)
 */
class MakeAdminCommand extends Command
{
    protected $description = 'Tạo module quản trị (migration, model, service, controller, view, route, test)';

    protected $signature = 'make:admin
        {name : Tên model số ít, ví dụ Product}
        {--label= : Tên module hiển thị, ví dụ "Sản phẩm"}
        {--item= : Tên một bản ghi trong thông báo, ví dụ "sản phẩm"}
        {--template : Module có bản ghi cố định (như trang chủ): chỉ sửa, sắp xếp và bật/tắt, không thêm/xóa}
        {--no-seo : Ẩn tab SEO}
        {--force : Ghi đè file đã tồn tại}';

    public function __construct(private readonly Filesystem $files)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $name = Str::studly(Str::singular((string) $this->argument('name')));

        if (! preg_match('/^[A-Z][A-Za-z0-9]*$/', $name)) {
            $this->error('Tên model không hợp lệ.');

            return self::FAILURE;
        }

        $replace = $this->replacements($name);
        $targets = $this->targets($replace);

        if (! $this->option('force')) {
            $existing = array_filter($targets, fn (string $path): bool => $this->files->exists($path));
            if ($existing !== [] || $this->moduleExists($replace['module'])) {
                foreach ($existing as $path) {
                    $this->error('Đã tồn tại: '.$this->relative($path));
                }
                if ($this->moduleExists($replace['module'])) {
                    $this->error('Module "'.$replace['module'].'" đã có trong config/admin.php.');
                }
                $this->line('Dùng --force để ghi đè.');

                return self::FAILURE;
            }
        }

        foreach ($targets as $stub => $path) {
            $this->files->ensureDirectoryExists(dirname($path));
            $this->files->put($path, strtr($this->files->get(base_path('stubs/admin/'.$stub.'.stub')), $this->placeholders($replace)));
            $this->components->info('Đã tạo '.$this->relative($path));
        }

        $this->registerRoute($replace);
        $this->registerModule($replace);

        $this->newLine();
        $this->line('Chạy <info>php artisan migrate</info>, rồi mở <info>/admin/'.$replace['path'].'</info>.');
        $this->line('Cấp quyền cho tài khoản ở mục Tài khoản (module "'.$replace['label'].'").');

        return self::SUCCESS;
    }

    /**
     * @return array<string, string>
     */
    private function replacements(string $name): array
    {
        $plural = Str::plural($name);
        $label = (string) ($this->option('label') ?: Str::headline($plural));

        return [
            'name' => $name,
            'variable' => Str::camel($name),
            'table' => Str::snake($plural),
            'descriptionTable' => Str::snake($name).'_descriptions',
            'module' => Str::snake($plural),
            'path' => Str::kebab($plural),
            'routePrefix' => Str::camel($plural),
            'viewFolder' => Str::kebab($plural),
            'label' => $label,
            'item' => (string) ($this->option('item') ?: Str::lower($label)),
            'seo' => $this->option('no-seo') ? 'false' : 'true',
            'timestamp' => now()->format('Y_m_d_His'),
        ];
    }

    /**
     * Stub name => destination path.
     *
     * @param  array<string, string>  $r
     * @return array<string, string>
     */
    private function targets(array $r): array
    {
        $test = $this->option('template') ? 'test-template' : 'test';

        return [
            'migration' => database_path("migrations/{$r['timestamp']}_create_{$r['table']}_tables.php"),
            'model' => app_path("Models/{$r['name']}.php"),
            'description' => app_path("Models/{$r['name']}Description.php"),
            'service' => app_path("Services/{$r['name']}Service.php"),
            'controller' => app_path("Http/Controllers/Backend/{$r['name']}Controller.php"),
            'view-index' => resource_path("views/backend/{$r['viewFolder']}/index.blade.php"),
            'view-form' => resource_path("views/backend/{$r['viewFolder']}/form.blade.php"),
            $test => base_path("tests/Feature/{$r['name']}ManagementTest.php"),
        ];
    }

    /**
     * @param  array<string, string>  $replace
     * @return array<string, string>
     */
    private function placeholders(array $replace): array
    {
        $placeholders = [];
        foreach ($replace as $key => $value) {
            $placeholders['{{ '.$key.' }}'] = $value;
        }

        return $placeholders;
    }

    /**
     * @param  array<string, string>  $r
     */
    private function registerRoute(array $r): void
    {
        $path = base_path('routes/web.php');
        $contents = $this->files->get($path);
        $only = $this->option('template') ? ", only: ['index', 'reorder', 'edit', 'update', 'settings']" : '';
        $line = "Route::adminResource('{$r['path']}', \\App\\Http\\Controllers\\Backend\\{$r['name']}Controller::class, '{$r['module']}'{$only});";

        if (str_contains($contents, $line)) {
            return;
        }

        $marker = '// make:admin:routes';
        if (! str_contains($contents, $marker)) {
            $this->components->warn('Không thấy dấu '.$marker.' trong routes/web.php. Hãy thêm tay: '.$line);

            return;
        }

        $this->files->put($path, str_replace($marker, $line."\n".$marker, $contents));
        $this->components->info('Đã thêm route vào routes/web.php');
    }

    /**
     * @param  array<string, string>  $r
     */
    private function registerModule(array $r): void
    {
        $path = config_path('admin.php');
        $contents = $this->files->get($path);

        if ($this->moduleExists($r['module'])) {
            return;
        }

        $marker = '// make:admin:modules';
        if (! str_contains($contents, $marker)) {
            $this->components->warn('Không thấy dấu '.$marker.' trong config/admin.php. Hãy thêm module vào danh sách tay.');

            return;
        }

        $indent = '        ';
        $entry = implode("\n", [
            $indent."'{$r['module']}' => [",
            $indent."    'label' => '".$this->quote($r['label'])."',",
            $indent."    'icon' => 'ph-squares-four',",
            $indent."    'route' => '{$r['routePrefix']}Index',",
            $indent."    'active' => ['{$r['routePrefix']}*'],",
            $indent."    'model' => \\App\\Models\\{$r['name']}::class,",
            $indent."    'dashboard' => true,",
            $indent.'],',
        ]);

        $this->files->put($path, str_replace($indent.$marker, $entry."\n".$indent.$marker, $contents));
        $this->components->info('Đã thêm module vào config/admin.php');
    }

    private function moduleExists(string $module): bool
    {
        $path = config_path('admin.php');

        return array_key_exists($module, config('admin.modules', []))
            || ($this->files->exists($path) && preg_match("/^\s*'".preg_quote($module, '/')."'\s*=>\s*\[/m", $this->files->get($path)) === 1);
    }

    private function quote(string $value): string
    {
        return str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
    }

    private function relative(string $path): string
    {
        return ltrim(str_replace(base_path(), '', $path), '/\\');
    }
}
