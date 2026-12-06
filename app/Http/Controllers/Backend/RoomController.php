<?php

namespace App\Http\Controllers\Backend;

use App\Models\Cinema;
use App\Models\Language;
use App\Models\Movie;
use App\Models\Room;
use App\Services\RoomService;
use Closure;
use Illuminate\Database\Eloquent\Model;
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
class RoomController extends AdminController
{
    protected string $model = Room::class;

    protected string $module = 'rooms';

    protected string $label = 'Phòng chiếu';

    protected string $itemLabel = 'phòng';

    protected string $service = RoomService::class;

    protected bool $seo = false;

    protected ?string $rowActionsView = 'backend.rooms.row-actions';

    protected function detailFields(): array
    {
        return [
            'name' => ['label' => 'Tên phòng', 'type' => 'text'],
        ];
    }

    protected function settingsFields(?Model $record = null): array
    {
        return [
            [
                'name' => 'cinema_id',
                'label' => 'Rạp',
                'type' => 'select',
                'blank' => 'Chưa phân loại',
                'options' => Cinema::List(Cinema::CATEGORY_TEMPLATE)->with('descriptions')->get()
                    ->mapWithKeys(fn (Cinema $cinema): array => [$cinema->id => $cinema->translatedName()])->all(),
            ],
            ['name' => 'formats', 'label' => 'Định dạng chiếu được', 'type' => 'checkboxes', 'options' => Movie::FORMATS],
        ];
    }

    protected function settingsRules(): array
    {
        return [
            'cinema_id' => ['required', 'integer', Rule::exists('cinemas', 'id')->whereNull('deleted_at')],
            'formats' => ['required', 'array', 'min:1'],
            'formats.*' => ['required', 'distinct', Rule::in(array_keys(Movie::FORMATS))],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Rạp', 'key' => 'cinema.translatedName', 'type' => 'relation'],
            ['label' => 'Định dạng', 'key' => 'formats', 'type' => 'list'],
        ];
    }

    protected function messages(): array
    {
        return [
            'cinema_id.required' => 'Bạn chưa chọn rạp.',
            'cinema_id.exists' => 'Rạp đã chọn không tồn tại.',
            'formats.required' => 'Bạn chưa chọn định dạng phòng chiếu được.',
            'formats.*.in' => 'Định dạng không hợp lệ.',
        ];
    }

    protected function rules(): array
    {
        $rules = parent::rules();

        foreach (Language::backend()->keys() as $code) {
            $rules["details.$code.name"][] = function (string $attribute, mixed $name, Closure $fail) use ($code): void {
                $cinemaId = (int) request('cinema_id');

                if ($cinemaId === 0) {
                    return;
                }

                $exists = Room::query()
                    ->where('cinema_id', $cinemaId)
                    ->when(request()->route('record'), fn ($query, $id) => $query->whereKeyNot($id))
                    ->whereHas('descriptions', fn ($query) => $query
                        ->where('language_code', $code)
                        ->where('name', trim($name)))
                    ->exists();

                if ($exists) {
                    $fail('Rạp này đã có phòng tên "'.trim($name).'".');
                }
            };
        }

        return $rules;
    }

    protected function blockingReason(Model $record): ?string
    {
        return $record->showtimes()->exists()
            ? 'Phòng vẫn còn suất chiếu, hãy xóa các suất chiếu trước.'
            : null;
    }
}
