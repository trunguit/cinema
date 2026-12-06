<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Language;
use Illuminate\Database\Eloquent\Model;

/**
 * The one place that builds public URLs. There is no language prefix: the
 * language is the one of the slug (slugs are unique across languages).
 *
 *  - home:     `/` in the main language, `/<home-category-slug>.html` in the others
 *  - category: `/<slug>.html`
 *  - detail:   `/<root-category-slug>/<item-slug>.html`
 */
class UrlService
{
    /** @var array<string, Category|null> root category by template, per request */
    private array $rootByTemplate = [];

    public function home(string $languageCode): ?string
    {
        if ($languageCode === Language::mainCode()) {
            return route('home');
        }

        $home = $this->rootOfTemplate('home');

        return $home === null ? null : $this->category($home, $languageCode);
    }

    /**
     * Page of a category in $languageCode, or null when it has no slug in that language.
     */
    public function category(Category $category, string $languageCode): ?string
    {
        if ($category->parent_id === 0 && $category->template === 'home' && $languageCode === Language::mainCode()) {
            return route('home');
        }

        $slug = $category->translation($languageCode)?->slug;

        return filled($slug) ? route('page', $slug) : null;
    }

    /**
     * Detail page of a news item, a movie... in $languageCode, or null when
     * the item or its page category has no slug in that language.
     */
    public function detail(Model $item, string $languageCode): ?string
    {
        $root = $this->rootOf($item);
        $rootSlug = $root?->translation($languageCode)?->slug;
        $itemSlug = method_exists($item, 'translation') ? $item->translation($languageCode)?->slug : null;

        return filled($rootSlug) && filled($itemSlug) ? route('page.detail', [$rootSlug, $itemSlug]) : null;
    }

    /**
     * URL of the same page in every public language: code => url (languages without one are left out).
     *
     * @param  callable(string): ?string  $urlFor
     * @return array<string, string>
     */
    public function alternates(callable $urlFor): array
    {
        return Language::frontend()->keys()
            ->mapWithKeys(fn (string $code): array => [$code => $urlFor($code)])
            ->filter()
            ->all();
    }

    /**
     * Root category whose page lists $item: the root of its own category when
     * it has one (news), otherwise the root category of its template (movies).
     */
    public function rootOf(Model $item): ?Category
    {
        $category = $item->getAttribute('category_id') ? $item->getRelationValue('category') : null;

        if ($category instanceof Category) {
            return $category->parent_id === 0 ? $category : $category->parent;
        }

        $template = array_search($item::class, config('admin.template_details', []), true);

        return $template === false ? null : $this->rootOfTemplate($template);
    }

    public function rootOfTemplate(string $template): ?Category
    {
        if (! array_key_exists($template, $this->rootByTemplate)) {
            $this->rootByTemplate[$template] = Category::query()
                ->with('descriptions')
                ->where('parent_id', 0)
                ->where('template', $template)
                ->visible()
                ->ordered()
                ->first();
        }

        return $this->rootByTemplate[$template];
    }
}
