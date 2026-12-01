<?php

namespace App\Admin;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Registers the routes of an admin module:
 *
 *     Route::adminResource('news', NewsController::class);
 *     Route::adminResource('home', HomeController::class, only: ['index', 'reorder', 'edit', 'update', 'settings']);
 *
 * Route names are the camelCase module name plus the action (`newsIndex`,
 * `newsEdit`, `newsUpdateSettings`...). Access needs the module permission.
 */
final class AdminRoutes
{
    /** @var array<string, array{0: string, 1: string, 2: string, 3: string, 4: string}> action => [verb, uri, method, name suffix, route name of the same list view] */
    public const array ACTIONS = [
        'index' => ['get', '/', 'index', 'Index'],
        'trash' => ['get', '/trash', 'index', 'Trash'],
        'create' => ['get', '/create', 'create', 'Create'],
        'store' => ['post', '/', 'store', 'Store'],
        'reorder' => ['patch', '/reorder', 'reorder', 'Reorder'],
        'edit' => ['get', '/{record}/edit', 'edit', 'Edit'],
        'update' => ['put', '/{record}', 'update', 'Update'],
        'settings' => ['patch', '/{record}/settings', 'updateSettings', 'UpdateSettings'],
        'destroy' => ['delete', '/{record}', 'destroy', 'Destroy'],
        'restore' => ['patch', '/{record}/restore', 'restore', 'Restore'],
        'forceDestroy' => ['delete', '/{record}/permanent', 'forceDestroy', 'ForceDestroy'],
    ];

    /**
     * @param  class-string  $controller
     * @param  list<string>|null  $only
     * @param  list<string>  $except
     */
    public static function register(string $path, string $controller, ?string $module = null, ?array $only = null, array $except = []): void
    {
        $module ??= str_replace('-', '_', $path);
        $prefix = Str::camel($module);
        $actions = array_diff($only ?? array_keys(self::ACTIONS), $except);

        Route::prefix('admin/'.$path)
            ->middleware(['auth', 'can:module,"'.$module.'"'])
            ->controller($controller)
            ->group(function () use ($actions, $prefix): void {
                foreach ($actions as $action) {
                    [$verb, $uri, $method, $suffix] = self::ACTIONS[$action];
                    $route = Route::$verb($uri, $method)->name($prefix.$suffix);

                    if (str_contains($uri, '{record}')) {
                        $route->whereNumber('record');
                    }
                }
            });
    }
}
