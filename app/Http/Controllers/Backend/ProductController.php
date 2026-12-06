<?php

namespace App\Http\Controllers\Backend;

use App\Models\Product;
use App\Services\ProductService;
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
class ProductController extends AdminController
{
    protected string $model = Product::class;

    protected string $module = 'products';

    protected string $label = 'Sản phẩm';

    protected string $itemLabel = 'sản phẩm';

    protected string $service = ProductService::class;

    protected bool $seo = false;

    protected function detailFields(): array
    {
        return [
            'name' => ['label' => 'Tiêu đề', 'type' => 'text'],
            'description' => ['label' => 'Nội dung', 'type' => 'editor-lite'],
        ];
    }

    protected function settingsFields(?Model $record = null): array
    {
        return [
            ['name' => 'image', 'label' => 'Hình ảnh', 'type' => 'image'],
            ['name' => 'price', 'label' => 'Giá', 'type' => 'number'],
        ];
    }

    protected function settingsRules(): array
    {
        return [
            'image' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Hình ảnh', 'key' => 'image', 'type' => 'image'],
            ['label' => 'Giá', 'key' => 'price', 'type' => 'money'],
        ];
    }
}
