<?php

namespace App\Http\Controllers\Backend;

use App\Models\Home;
use App\Services\HomeService;
use Illuminate\Database\Eloquent\Model;

/**
 * The four fixed sections of the home page (banner, search, movies, news).
 * Only their name, order and visibility are edited; the routes have no
 * create or delete, and the template of a section never changes.
 */
class HomeController extends AdminController
{
    protected string $model = Home::class;

    protected string $module = 'homes';

    protected string $label = 'Trang chủ';

    protected string $itemLabel = 'section';

    protected string $service = HomeService::class;

    protected bool $seo = false;

    protected function detailFields(): array
    {
        return [
            'name' => ['label' => 'Tên section', 'type' => 'text'],
        ];
    }

    protected function settingsFields(?Model $record = null): array
    {
        return [];
    }

    protected function settingsRules(): array
    {
        return [];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Template', 'key' => 'template_label'],
        ];
    }
}
