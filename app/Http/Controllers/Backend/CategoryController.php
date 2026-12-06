<?php

namespace App\Http\Controllers\Backend;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Language;
use App\Models\News;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends AdminController
{
    protected string $model = Category::class;

    protected string $module = 'categories';

    protected string $label = 'Danh mục';

    protected string $itemLabel = 'danh mục';

    protected ?string $rowActionsView = 'backend.categories.row-actions';

    protected function detailFields(): array
    {
        return [
            'name' => ['label' => 'Tên danh mục', 'type' => 'text'],
            'tagline' => ['label' => 'Tagline', 'type' => 'text'],
            'desc_short' => ['label' => 'Mô tả ngắn', 'type' => 'text'],
        ];
    }

    protected function settingsFields(?Model $record = null): array
    {
        return [
            ['name' => 'image', 'label' => 'Ảnh đại diện', 'type' => 'image'],
            ['name' => 'template', 'label' => 'Template', 'type' => 'select', 'blank' => 'Không dùng template',
                'options' => config('admin.category_templates')],
        ];
    }

    protected function settingsRules(): array
    {
        return [
            'image' => ['nullable', 'string', 'max:255'],
            'template' => ['nullable', 'string', Rule::in(array_keys(config('admin.category_templates')))],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Hình ảnh', 'key' => 'image', 'type' => 'image'],
            ['label' => 'Template', 'key' => 'template'],
        ];
    }

    protected function scopeQuery(Request $request): Builder
    {
        return Category::query()->where('parent_id', $this->parent($request)?->id ?? 0);
    }

    protected function createAttributes(Request $request): array
    {
        return ['parent_id' => $this->parent($request)?->id ?? 0];
    }

    protected function siblings(Request $request, ?Model $record = null): Builder
    {
        return Category::query()->where('parent_id', $record?->parent_id ?? $this->parent($request)?->id ?? 0);
    }

    protected function persistentQuery(Request $request, ?Model $record = null): array
    {
        $parentId = $record !== null ? $record->parent_id : $this->parent($request)?->id;

        return ['filter_parent' => $parentId ?: null];
    }

    protected function indexData(Request $request): array
    {
        $parent = $this->parent($request);

        return [
            'parent' => $parent,
            'title' => $parent?->translatedName(Language::mainCode()) ?? $this->label,
            'backUrl' => $parent ? route('categoriesIndex') : null,
        ];
    }

    protected function blockingReason(Model $record): ?string
    {
        if (Category::query()->withTrashed()->where('parent_id', $record->getKey())->exists()
            || News::query()->withTrashed()->where('category_id', $record->getKey())->exists()) {
            return 'Danh mục còn danh mục con hoặc bài viết. Hãy chuyển chúng sang danh mục khác trước khi xóa vĩnh viễn.';
        }

        if (Banner::query()->withTrashed()->where('category_id', $record->getKey())->exists()) {
            return 'Danh mục còn banner. Hãy xóa hoặc chuyển banner sang trang khác trước khi xóa vĩnh viễn.';
        }

        return null;
    }

    /**
     * The root category chosen with `?filter_parent=`, or null for the root list.
     */
    private function parent(Request $request): ?Category
    {
        if (! $request->attributes->has('category.parent')) {
            $filter = $request->validate(['filter_parent' => ['nullable', 'integer', 'min:1']]);

            $request->attributes->set('category.parent', isset($filter['filter_parent'])
                ? Category::query()->where('parent_id', 0)->with('descriptions')->findOrFail($filter['filter_parent'])
                : null);
        }

        return $request->attributes->get('category.parent');
    }
}
