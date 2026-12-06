<?php

namespace App\Http\Controllers\Backend;

use App\Models\Banner;
use App\Services\BannerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Banners of each page (root category). Rules of a page (slider with movie
 * links on the home page, a single banner elsewhere) live in BannerService.
 */
class BannerController extends AdminController
{
    protected string $model = Banner::class;

    protected string $module = 'banners';

    protected string $label = 'Banner';

    protected string $itemLabel = 'banner';

    protected string $service = BannerService::class;

    protected bool $seo = false;

    public function create(Request $request): View
    {
        return $this->formView($request, new Banner(['category_id' => $this->filterCategory($request)]), collect());
    }

    public function restore(string $record): RedirectResponse
    {
        $this->banners()->restore($this->findRecord($record, trashed: true));

        return back();
    }

    protected function detailFields(): array
    {
        return [
            'name' => ['label' => 'Tiêu đề', 'type' => 'text'],
            'desc_short' => ['label' => 'Mô tả ngắn', 'type' => 'textarea'],
        ];
    }

    protected function settingsFields(?Model $record = null): array
    {
        return [
            ['name' => 'image', 'label' => 'Ảnh banner', 'type' => 'image'],
            ['name' => 'category_id', 'label' => 'Trang', 'type' => 'select', 'blank' => '— Chọn trang —',
                'options' => $this->banners()->pageOptions()],
            ['name' => 'movie_id', 'label' => 'Phim (chỉ banner trang chủ)', 'type' => 'select', 'blank' => '— Không gắn phim —',
                'options' => $this->banners()->movieOptions()],
        ];
    }

    protected function settingsRules(): array
    {
        return [
            'image' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer'],
            'movie_id' => ['nullable', 'integer'],
        ];
    }

    protected function messages(): array
    {
        return [
            'image.required' => 'Bạn chưa chọn ảnh banner.',
            'category_id.required' => 'Bạn chưa chọn trang cho banner.',
        ];
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Ảnh', 'key' => 'image', 'type' => 'image'],
            ['label' => 'Trang', 'key' => 'category.translatedName', 'type' => 'relation'],
            ['label' => 'Phim', 'key' => 'movie.translatedName', 'type' => 'relation'],
        ];
    }

    protected function filterRules(): array
    {
        return [...parent::filterRules(), 'category_id' => ['nullable', 'integer']];
    }

    protected function scopeQuery(Request $request): Builder
    {
        return Banner::query()
            ->with(['category.descriptions', 'movie.descriptions'])
            ->when($this->filterCategory($request), fn (Builder $query, int $categoryId): Builder => $query->ofCategory($categoryId));
    }

    protected function siblings(Request $request, ?Model $record = null): Builder
    {
        return Banner::query()->ofCategory((int) $request->input('category_id', $record?->category_id));
    }

    protected function persistentQuery(Request $request, ?Model $record = null): array
    {
        return ['category_id' => $this->filterCategory($request)];
    }

    protected function indexData(Request $request): array
    {
        return ['pages' => $this->banners()->pageOptions()];
    }

    private function filterCategory(Request $request): ?int
    {
        $categoryId = $request->query('category_id');

        return is_numeric($categoryId) ? (int) $categoryId : null;
    }

    private function banners(): BannerService
    {
        return app(BannerService::class);
    }
}
