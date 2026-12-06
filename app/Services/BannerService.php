<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Movie;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Banners of the site pages (root categories).
 *
 *  - Home page (category template `home`): a slider, every banner links to a movie.
 *  - Any other page: a single banner without link.
 */
class BannerService extends TranslatableService
{
    public function __construct(
        private FilemanagerService $files,
        private UrlService $urls,
    ) {}

    /**
     * @param  Banner  $record
     * @param  array<string, mixed>  $data
     */
    public function persist(Model $record, array $data, ?Builder $siblings = null): Model
    {
        return $this->transaction(function () use ($record, $data, $siblings): Model {
            $categoryId = (int) ($data['category_id'] ?? $record->category_id);
            $data['movie_id'] = filled($data['movie_id'] ?? null) ? (int) $data['movie_id'] : null;

            $this->assertFitsPage($record, $this->lockPage($categoryId), $data['movie_id']);

            return parent::persist($record, $data, $siblings);
        });
    }

    /**
     * Put a trashed banner back, unless its page already has its single banner.
     */
    public function restore(Banner $banner): void
    {
        $this->transaction(function () use ($banner): void {
            $this->assertFitsPage($banner, $this->lockPage($banner->category_id), $banner->movie_id);
            $banner->restore();
        });
    }

    /**
     * Root categories a banner can belong to: id => name ("(slider)" for the home page).
     *
     * @return array<int, string>
     */
    public function pageOptions(): array
    {
        return Category::query()->with('descriptions')->where('parent_id', 0)->ordered()->get()
            ->mapWithKeys(fn (Category $page): array => [
                $page->id => $page->translatedName().($page->template === Banner::SLIDER_TEMPLATE ? ' (slider, có link phim)' : ''),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public function movieOptions(): array
    {
        return Movie::query()->with('descriptions')->ordered()->get()
            ->mapWithKeys(fn (Movie $movie): array => [$movie->id => $movie->translatedName()])
            ->all();
    }

    /**
     * Visible slides of the home page slider, with their movie and `image_url`.
     *
     * @return Collection<int, Banner>
     */
    public function homeSlides(): Collection
    {
        return Banner::query()
            ->with(['descriptions', 'movie.descriptions'])
            ->whereHas('category', fn (Builder $page): Builder => $page->where('parent_id', 0)->where('template', Banner::SLIDER_TEMPLATE))
            ->visible()
            ->ordered()
            ->get()
            ->each(fn (Banner $banner): Banner => $this->withImageUrl($banner));
    }

    /**
     * The single visible banner of a page with its `image_url`, or null.
     */
    public function pageBanner(int $categoryId): ?Banner
    {
        $banner = Banner::query()->with('descriptions')->ofCategory($categoryId)->visible()->ordered()->first();

        return $banner === null ? null : $this->withImageUrl($banner);
    }

    /**
     * Full-size public `image_url` (webp when available) and, for a slide,
     * the `movie_url` of its movie detail page in the current language.
     */
    private function withImageUrl(Banner $banner): Banner
    {
        return $banner
            ->setAttribute('image_url', $banner->image ? $this->files->imageUrl($banner->image) : null)
            ->setAttribute('movie_url', $banner->movie ? $this->urls->detail($banner->movie, app()->getLocale()) : null);
    }

    private function lockPage(int $categoryId): ?Category
    {
        return Category::query()->with('descriptions')->where('parent_id', 0)->lockForUpdate()->find($categoryId);
    }

    private function assertFitsPage(Banner $banner, ?Category $page, ?int $movieId): void
    {
        if ($page === null) {
            $this->fail('category_id', 'Hãy chọn một trang (danh mục gốc) cho banner.');
        }

        if ($page->template === Banner::SLIDER_TEMPLATE) {
            if ($movieId === null || ! Movie::query()->whereKey($movieId)->exists()) {
                $this->fail('movie_id', 'Banner trang chủ phải gắn với một phim để làm link.');
            }

            return;
        }

        if ($movieId !== null) {
            $this->fail('movie_id', 'Banner của trang "'.$page->translatedName().'" không có link phim. Hãy bỏ chọn phim.');
        }

        $hasBanner = Banner::query()
            ->ofCategory($page->id)
            ->when($banner->exists, fn (Builder $query): Builder => $query->whereKeyNot($banner->getKey()))
            ->exists();

        if ($hasBanner) {
            $this->fail('category_id', 'Trang "'.$page->translatedName().'" chỉ có 1 banner. Hãy sửa banner đang có.');
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
