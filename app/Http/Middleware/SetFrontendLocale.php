<?php

namespace App\Http\Middleware;

use App\Models\Language;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the public site language from the `{locale}` URL segment (main language
 * when there is none) and 404s for languages that are disabled on the frontend.
 */
class SetFrontendLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $code = $request->route('locale') ?? Language::mainCode();

        abort_unless(Language::frontend()->has($code), 404);
        abort_if($request->route('locale') !== null && $code === Language::mainCode(), 404);

        app()->setLocale($code);

        return $next($request);
    }
}
