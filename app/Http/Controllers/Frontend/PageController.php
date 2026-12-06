<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Services\BannerService;
use App\Services\HomeService;
use App\Services\PageService;
use App\Services\UrlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Public pages, addressed by slug only (no language prefix):
 *
 *  - `/`                               home page in the main language
 *  - `/{slug}.html`                    a category page; the home category in another language is its home page
 *  - `/{category}/{slug}.html`         a detail page (news item, movie...) of a root category
 *
 * The language of the page is the language of its slug.
 */
class PageController extends Controller
{
    public function __construct(
        private PageService $pages,
        private UrlService $urls,
        private HomeService $homes,
        private BannerService $banners,
    ) {}

    public function home(): View
    {
        return $this->renderHome(Language::mainCode());
    }

    public function category(string $slug): View|RedirectResponse
    {
        ['category' => $category, 'language' => $language] = $this->pages->findCategory($slug) ?? abort(404);
        $root = $this->pages->rootOf($category);

        if ($root->template === 'home') {
            return $language === Language::mainCode()
                ? redirect()->route('home', status: 301)
                : $this->renderHome($language);
        }

        $view = 'frontend.pages.'.$root->template;
        abort_unless(view()->exists($view), 404);
        app()->setLocale($language);

        return view($view, [
            'category' => $category,
            'root' => $root,
            'rootUrl' => $this->urls->category($root, $language),
            'alternates' => $this->urls->alternates(fn (string $code): ?string => $this->urls->category($category, $code)),
            ...match ($root->template) {
                'news' => ['news' => $this->pages->newsOf($category), 'children' => $this->pages->childrenOf($root)],
                'movie' => ['movies' => $this->pages->movies()],
                default => [],
            },
        ]);
    }

    public function detail(string $category, string $slug): View|RedirectResponse
    {
        ['category' => $root, 'language' => $language] = $this->pages->findCategory($category) ?? abort(404);
        abort_unless($root->parent_id === 0, 404);

        ['item' => $item, 'language' => $itemLanguage] = $this->pages->findDetail($root, $slug) ?? abort(404);

        if ($itemLanguage !== $language) {
            return redirect($this->urls->detail($item, $itemLanguage) ?? abort(404), 301);
        }

        $view = 'frontend.pages.'.$root->template.'-detail';
        abort_unless(view()->exists($view), 404);
        app()->setLocale($language);

        return view($view, [
            'item' => $this->pages->decorate($item),
            'root' => $root,
            'rootUrl' => $this->urls->category($root, $language),
            'alternates' => $this->urls->alternates(fn (string $code): ?string => $this->urls->detail($item, $code)),
        ]);
    }

    /**
     * Old `/en`-style address of a home page: send it to the page that replaced it.
     */
    public function legacyLocale(string $locale): RedirectResponse
    {
        abort_unless(Language::frontend()->has($locale) && $locale !== Language::mainCode(), 404);

        return redirect($this->urls->home($locale) ?? abort(404), 301);
    }

    private function renderHome(string $language): View
    {
        app()->setLocale($language);
        $sections = $this->homes->visibleSections();
        $templates = $sections->pluck('template');

        return view('home', [
            'sections' => $sections,
            'slides' => $templates->contains('banner') ? $this->banners->homeSlides() : collect(),
            'movieTabs' => $templates->contains('movies') ? $this->homes->movieTabs() : [],
            'news' => $templates->contains('news') ? $this->homes->latestNews() : collect(),
            'alternates' => $this->urls->alternates(fn (string $code): ?string => $this->urls->home($code)),
        ]);
    }
}
