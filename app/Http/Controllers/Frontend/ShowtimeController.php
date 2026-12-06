<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Movie;
use App\Services\ShowtimeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Showtimes for the "Mua vé" popup of a movie page.
 */
class ShowtimeController extends Controller
{
    public function __construct(private ShowtimeService $showtimes) {}

    public function forMovie(Request $request, Movie $movie): JsonResponse
    {
        abort_unless($movie->status === 1, 404);

        $validated = $request->validate([
            'lang' => ['nullable', 'string', Rule::in(Language::frontend()->keys()->all())],
        ]);
        app()->setLocale($validated['lang'] ?? Language::mainCode());

        return response()->json($this->showtimes->onSaleForMovie($movie));
    }
}
