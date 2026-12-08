<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOCKOUT_SECONDS = 60;

    public function create(Request $request): View
    {
        // Remember where a guest came from (e.g. a product page) so login
        // returns them there instead of the home page.
        $previous = url()->previous();
        $appParts = parse_url(url('/'));
        $prevParts = parse_url($previous);
        $sameOrigin = is_array($appParts)
            && is_array($prevParts)
            && ($prevParts['scheme'] ?? null) === ($appParts['scheme'] ?? null)
            && strtolower((string) ($prevParts['host'] ?? '')) === strtolower((string) ($appParts['host'] ?? ''))
            && ($prevParts['port'] ?? null) === ($appParts['port'] ?? null);
        $prevPath = $prevParts['path'] ?? '/';
        $isAuthPage = (bool) preg_match('#^/(login|register|forgot-password|reset-password)(/|$)#', $prevPath);

        if (! $request->session()->has('url.intended')
            && $sameOrigin
            && rtrim($previous, '/') !== rtrim(url('/'), '/')
            && ! $isAuthPage) {
            $request->session()->put('url.intended', $previous);
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $email = Str::lower(trim($credentials['email']));
        $throttleKey = 'login:'.sha1($email.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['email' => "Too many login attempts. Please try again in {$seconds} seconds."])
                ->onlyInput('email');
        }

        $user = User::where('email', $email)->first();

        if (! $user || $user->status !== 'Active' || ! Hash::check($credentials['password'], $user->password_hash)) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);

            return back()->withErrors(['email' => 'The provided credentials are invalid or the account is inactive.'])
                ->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if (in_array($user->role->role_name, ['Admin', 'Owner'], true)) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return redirect()->intended(route('home'));
    }

    public function destroy(): RedirectResponse
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('home');
    }
}
