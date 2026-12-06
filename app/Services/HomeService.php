<?php

namespace App\Services;

use App\Models\Home;
use App\Models\Movie;
use App\Models\News;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin side: listing and saving come from TranslatableService.
 * Public side: the visible sections of the home page and their data.
 */
class HomeService extends TranslatableService
{
    public function __construct(private PageService $pages) {}

    /**
     * Visible sections in the order set in the admin.
     *
     * @return Collection<int, Home>
     */
    public function visibleSections(): Collection
    {
        return Home::query()
            ->with('descriptions')
            ->whereIn('template', array_keys(Home::TEMPLATES))
            ->visible()
            ->ordered()
            ->get();
    }

    /**
     * Visible movies for the movies section, split into tabs, each with its `url` and full-size `image_url`.
     *
     * @return array{now_showing: Collection<int, Movie>, coming_soon: Collection<int, Movie>}
     */
    public function movieTabs(int $limit = 12): array
    {
        $movies = fn (string $scope): Collection => Movie::query()->with('descriptions')->visible()->{$scope}()->ordered()->limit($limit)->get()
            ->each(fn (Movie $movie): Model => $this->pages->decorate($movie));

        return ['now_showing' => $movies('nowShowing'), 'coming_soon' => $movies('comingSoon')];
    }

    /**
     * Newest visible news for the news section, each with its `url` and full-size `image_url`.
     *
     * @return Collection<int, News>
     */
    public function latestNews(int $limit = 3): Collection
    {
        return News::query()->with(['descriptions', 'category.descriptions', 'category.parent.descriptions'])->visible()->latest('id')->limit($limit)->get()
            ->each(fn (News $news): Model => $this->pages->decorate($news));
    }
}
