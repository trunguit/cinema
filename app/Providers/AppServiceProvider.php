<?php

namespace App\Providers;

use App\Admin\AdminRoutes;
use App\Models\Language;
use App\Models\User;
use App\Services\UrlService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as BladeView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One instance per request so the root categories it looks up are cached.
        $this->app->scoped(UrlService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $appUrl = config('app.url');
        $host = parse_url($appUrl, PHP_URL_HOST);
        if (is_string($host) && str_ends_with($host, '.trycloudflare.com')) {
            URL::useOrigin($appUrl);
            URL::forceScheme('https');
        }

        Route::macro('adminResource', function (string $path, string $controller, ?string $module = null, ?array $only = null, array $except = []): void {
            AdminRoutes::register($path, $controller, $module, $only, $except);
        });

        View::composer(['home', 'frontend.*'], function (BladeView $view): void {
            $view->with([
                'language' => app()->getLocale(),
                'languages' => Language::frontend(),
                'mainLanguageCode' => Language::mainCode(),
                'homeUrl' => app(UrlService::class)->home(app()->getLocale()) ?? route('home'),
            ]);
        });

        Gate::define('manage-media', fn (User $user): bool => $user->isActiveAdmin());
        Gate::define('module', fn (User $user, string $module): bool => $user->canAccessModule($module));
        Gate::define('manage-accounts', fn (User $user): bool => $user->isActiveAdmin() && $user->hasFullAccess());
    }
}
