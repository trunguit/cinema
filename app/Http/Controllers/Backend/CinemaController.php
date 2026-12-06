<?php

namespace App\Http\Controllers\Backend;

use App\Models\Cinema;
use App\Services\CinemaService;
use App\Services\ProvinceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * List, search, trash, create, edit, order and status come from AdminController.
 * Override a hook only to change the module, for example:
 *
 *  - detailFields()   fields of each language (name, desc_short, description...)
 *  - settingsFields() + settingsRules()   extra inputs of the "Cài đặt" panel
 *  - columns()        extra columns in the list
 *  - blockingReason() stop a permanent delete while the record is still used
 */
class CinemaController extends AdminController
{
    protected string $model = Cinema::class;

    protected string $module = 'cinemas';

    protected string $label = 'Rạp chiếu phim';

    protected string $itemLabel = 'rạp';

    protected string $service = CinemaService::class;

    protected bool $seo = false;

    protected function detailFields(): array
    {
        return [
            'name' => ['label' => 'Tên rạp', 'type' => 'text'],
            'address' => ['label' => 'Địa chỉ', 'type' => 'text'],
        ];
    }

    protected function settingsFields(?Model $record = null): array
    {
        return [
            [
                'name' => 'province_id',
                'label' => 'Tỉnh / thành phố',
                'type' => 'select',
                'blank' => '— Chọn tỉnh / thành phố —',
                'options' => app(ProvinceService::class)->options(),
            ],
        ];
    }

    protected function settingsRules(): array
    {
        return [
            'province_id' => ['required', 'integer', Rule::exists('provinces', 'id')],
        ];
    }

    protected function messages(): array
    {
        return [
            'province_id.required' => 'Bạn chưa chọn tỉnh / thành phố.',
            'province_id.exists' => 'Tỉnh / thành phố đã chọn không tồn tại.',
        ];
    }

    protected function scopeQuery(Request $request): Builder
    {
        return Cinema::query()->with('province');
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Tỉnh / thành phố', 'key' => 'province.name'],
            ['label' => 'Địa chỉ', 'key' => 'address', 'type' => 'translated'],
        ];
    }
}
