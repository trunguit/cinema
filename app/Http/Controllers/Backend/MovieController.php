<?php

namespace App\Http\Controllers\Backend;

use App\Models\Movie;
use App\Services\MovieService;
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
class MovieController extends AdminController
{
    protected string $model = Movie::class;

    protected string $module = 'movies';

    protected string $label = 'Phim';

    protected string $itemLabel = 'phim';

    protected string $service = MovieService::class;

    protected bool $seo = true;

    protected function detailFields(): array
    {
        return [
            'name' => ['label' => 'Tên phim', 'type' => 'text'],
            'desc_short' => ['label' => 'Mô tả ngắn', 'type' => 'textarea'],
        ];
    }

    protected function settingsFields(?Model $record = null): array
    {
        return [
            ['name' => 'image', 'label' => 'Poster', 'type' => 'image'],
            ['name' => 'formats', 'label' => 'Định dạng', 'type' => 'checkboxes', 'options' => Movie::FORMATS],
            ['name' => 'director', 'label' => 'Đạo diễn', 'type' => 'text', 'placement' => 'content'],
            ['name' => 'trailer_url', 'label' => 'Trailer', 'type' => 'text', 'placement' => 'content'],
            ['name' => 'genres', 'label' => 'Thể loại (cách nhau dấu phẩy)', 'type' => 'textarea', 'placement' => 'content', 'wide' => true],
            ['name' => 'cast', 'label' => 'Diễn viên (cách nhau dấu phẩy)', 'type' => 'textarea', 'placement' => 'content', 'wide' => true],
            ['name' => 'release_date', 'label' => 'Ngày khởi chiếu', 'type' => 'date', 'placement' => 'content'],
            ['name' => 'duration', 'label' => 'Thời lượng (phút)', 'type' => 'number', 'placement' => 'content'],
            ['name' => 'language', 'label' => 'Ngôn ngữ', 'type' => 'text', 'placement' => 'content'],
            ['name' => 'rating', 'label' => 'Mác phim', 'type' => 'select', 'placement' => 'content', 'options' => collect(Movie::RATINGS)->map(fn (string $label, string $code): string => $code.' - '.$label)->all()],
        ];
    }

    protected function settingsRules(): array
    {
        return [
            'image' => ['nullable', 'string', 'max:255'],
            'formats' => ['required', 'array', 'min:1'],
            'formats.*' => ['required', 'distinct', Rule::in(array_keys(Movie::FORMATS))],
            'director' => ['nullable', 'string', 'max:255'],
            'cast' => ['nullable', 'string', 'max:1000'],
            'genres' => ['nullable', 'string', 'max:255'],
            'release_date' => ['required', 'date'],
            'trailer_url' => ['nullable', 'string', 'max:255'],
            'duration' => ['required', 'integer', 'min:1', 'max:600'],
            'language' => ['nullable', 'string', 'max:100'],
            'rating' => ['required', Rule::in(array_keys(Movie::RATINGS))],
        ];
    }

    protected function messages(): array
    {
        return [
            'formats.required' => 'Bạn chưa chọn định dạng phim.',
            'formats.*.in' => 'Định dạng phim không hợp lệ.',
            'release_date.required' => 'Bạn chưa nhập ngày khởi chiếu.',
            'duration.required' => 'Bạn chưa nhập thời lượng.',
            'rating.required' => 'Bạn chưa chọn mác phim.',
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Poster', 'key' => 'image', 'type' => 'image'],
            ['label' => 'Khởi chiếu', 'key' => 'release_date', 'type' => 'date'],
            ['label' => 'Thời lượng', 'key' => 'duration'],
            ['label' => 'Định dạng', 'key' => 'formats', 'type' => 'list'],
            ['label' => 'Mác', 'key' => 'rating'],
        ];
    }

    protected function blockingReason(Model $record): ?string
    {
        return $record->showtimes()->exists()
            ? 'Phim vẫn còn suất chiếu, hãy xóa các suất chiếu trước.'
            : null;
    }
}
