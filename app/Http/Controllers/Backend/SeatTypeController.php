<?php

namespace App\Http\Controllers\Backend;

use App\Models\SeatType;
use App\Services\SeatTypeService;
use Illuminate\Database\Eloquent\Model;

/**
 * List, search, trash, create, edit, order and status come from AdminController.
 * Override a hook only to change the module, for example:
 *
 *  - detailFields()   fields of each language (name, desc_short, description...)
 *  - settingsFields() + settingsRules()   extra inputs of the "Cài đặt" panel
 *  - columns()        extra columns in the list
 *  - blockingReason() stop a permanent delete while the record is still used
 */
class SeatTypeController extends AdminController
{
    protected string $model = SeatType::class;

    protected string $module = 'seat_types';

    protected string $label = 'Loại ghế';

    protected string $itemLabel = 'loại ghế';

    protected string $service = SeatTypeService::class;

    protected bool $seo = false;

    protected function detailFields(): array
    {
        return [
            'name' => ['label' => 'Tên loại ghế', 'type' => 'text'],
        ];
    }

    protected function settingsFields(?Model $record = null): array
    {
        return [
            ['name' => 'surcharge', 'label' => 'Tiền phụ thu', 'type' => 'number'],
        ];
    }

    protected function settingsRules(): array
    {
        return [
            'surcharge' => ['required', 'integer', 'min:0', 'max:10000000'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Tiền phụ thu', 'key' => 'surcharge', 'type' => 'money'],
        ];
    }
}
