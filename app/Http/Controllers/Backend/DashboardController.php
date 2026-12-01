<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\FilemanagerService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, FilemanagerService $filemanager): View
    {
        $cards = collect(config('admin.modules'))
            ->filter(fn (array $module, string $key): bool => ($module['dashboard'] ?? false)
                && isset($module['model'])
                && $request->user()->canAccessModule($key))
            ->map(fn (array $module): array => [
                'label' => $module['label'],
                'route' => $module['route'],
                'total' => $module['model']::query()->count(),
                'visible' => $module['model']::query()->where('status', 1)->count(),
            ])->values();

        $totals = $filemanager->totals();

        return view('backend.dashboard', compact('cards', 'totals'));
    }
}
