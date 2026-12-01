<?php

namespace App\Http\Controllers\Backend;

use App\Models\Category;
use App\Models\News;
use Illuminate\Database\Eloquent\Model;

class NewsController extends AdminController
{
    protected string $model = News::class;

    protected string $module = 'news';

    protected string $label = 'Tin tức';

    protected string $itemLabel = 'bài viết';

    protected function detailFields(): array
    {
        return [
            'name' => ['label' => 'Tiêu đề', 'type' => 'text'],
            'desc_short' => ['label' => 'Mô tả ngắn', 'type' => 'editor-lite'],
            'description' => ['label' => 'Nội dung', 'type' => 'editor'],
        ];
    }

    protected function settingsFields(?Model $record = null): array
    {
        return [
            ['name' => 'image', 'label' => 'Ảnh đại diện', 'type' => 'image'],
            ['name' => 'category_id', 'label' => 'Danh mục', 'type' => 'select', 'blank' => 'Chưa phân loại',
                'options' => Category::childrenOfTemplate(News::CATEGORY_TEMPLATE)->with('descriptions')->get()
                    ->mapWithKeys(fn (Category $category): array => [$category->id => $category->translatedName()])->all()],
        ];
    }

    protected function settingsRules(): array
    {
        return [
            'image' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== null && ! Category::childrenOfTemplate(News::CATEGORY_TEMPLATE)->whereKey($value)->exists()) {
                    $fail('Vui lòng chọn danh mục thuộc mục tin tức.');
                }
            }],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Hình ảnh', 'key' => 'image', 'type' => 'image'],
            ['label' => 'Danh mục', 'key' => 'category.translatedName', 'type' => 'relation'],
        ];
    }
}
