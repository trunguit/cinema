<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminSessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $key = 'admin-login:'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Bạn đã thử quá nhiều lần. Hãy thử lại sau '.RateLimiter::availableIn($key).' giây.',
            ]);
        }

        if (! Auth::attempt($credentials + ['is_admin' => true, 'status' => true], $request->boolean('remember'))) {
            RateLimiter::hit($key);
            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu không đúng.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $dashboard = route('dashboard');
        $intended = $request->session()->get('url.intended');

        if (is_string($intended)) {
            $origin = parse_url($dashboard);
            $destination = parse_url($intended);
            foreach (['scheme', 'host', 'port'] as $part) {
                if (($origin[$part] ?? null) !== ($destination[$part] ?? null)) {
                    $request->session()->forget('url.intended');
                    break;
                }
            }
        }

        return redirect()->intended($dashboard);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
