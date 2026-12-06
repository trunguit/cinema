<?php

namespace App\Services;

use App\Models\Category;
use App\Models\CategoryDescription;
use App\Models\Language;
use App\Models\Movie;
use App\Models\News;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Finds what a public URL points at. The slug alone tells the record and its
 * language, so URLs carry no language prefix.
 */
class PageService
{
    public function __construct(
        private UrlService $urls,
        private FilemanagerService $files,
    ) {}

    /**
     * The visible category of $slug and the language of that slug, or null
     * (unknown slug, hidden category, or a language closed on the site).
     *
     * @return array{category: Category, language: string}|null
     */
    public function findCategory(string $slug): ?array
    {
        $description = CategoryDescription::query()->where('slug', $slug)->first();

        if ($description === null || ! Language::frontend()->has($description->language_code)) {
            return null;
        }

        $category = Category::query()
            ->with(['descriptions', 'parent.descriptions'])
            ->visible()
            ->find($description->record_id);

        if ($category === null || ($category->parent_id !== 0 && ($category->parent === null || $category->parent->status !== 1))) {
            return null;
        }

        return ['category' => $category, 'language' => $description->language_code];
    }

    public function rootOf(Category $category): Category
    {
        return $category->parent_id === 0 ? $category : $category->parent;
    }

    /**
     * The visible item of $slug on the detail pages of $root, with the language
     * of its slug (which may differ from the one of the category slug), or null.
     *
     * @return array{item: Model, language: string}|null
     */
    public function findDetail(Category $root, string $slug): ?array
    {
        /** @var class-string<Model>|null $model */
        $model = config('admin.template_details.'.$root->template);

        if ($model === null) {
            return null;
        }

        $description = $model::descriptionModel()::query()->where('slug', $slug)->first();

        if ($description === null || ! Language::frontend()->has($description->language_code)) {
            return null;
        }

        $item = $model::query()->with('descriptions')->visible()->find($description->record_id);

        if ($item === null || $this->urls->rootOf($item)?->is($root) !== true) {
            return null;
        }

        return ['item' => $item, 'language' => $description->language_code];
    }

    /**
     * News of a news page: the category itself and, for a root page, all its children.
     */
    public function newsOf(Category $category, int $perPage = 9): LengthAwarePaginator
    {
        $categoryIds = $category->parent_id === 0
            ? $category->children()->pluck('id')->push($category->id)
            : collect([$category->id]);

        $news = News::query()
            ->with(['descriptions', 'category.parent.descriptions', 'category.descriptions'])
            ->whereIn('category_id', $categoryIds)
            ->visible()
            ->latest('id')
            ->paginate($perPage);

        $news->getCollection()->each(fn (News $item): News => $this->decorate($item));

        return $news;
    }

    /**
     * Visible movies of the movie page, each with its `url` and full-size `image_url`.
     */
    public function movies(int $perPage = 12): LengthAwarePaginator
    {
        $movies = Movie::query()->with('descriptions')->visible()->ordered()->paginate($perPage);

        $movies->getCollection()->each(fn (Movie $movie): Movie => $this->decorate($movie));

        return $movies;
    }

    /**
     * Visible child categories of a root page, each with its `url`.
     *
     * @return Collection<int, Category>
     */
    public function childrenOf(Category $root): Collection
    {
        return $root->children()->with('descriptions')->visible()->ordered()->get()
            ->each(fn (Category $child): Category => $child->setAttribute('url', $this->urls->category($child, app()->getLocale())));
    }

    /**
     * Add the public `url` and full-size `image_url` an item needs in a list or a detail page.
     */
    public function decorate(Model $item): Model
    {
        $image = $item->getAttribute('image');

        return $item
            ->setAttribute('url', $this->urls->detail($item, app()->getLocale()))
            ->setAttribute('image_url', $image ? $this->files->imageUrl($image) : null);
    }
}
