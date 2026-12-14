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
        // Remember where a guest came from (explicit safe ?redirect= or same-origin referer)
        // so login/registration returns them to the product or menu instead of Home.
        $requestedRedirect = trim((string) $request->query('redirect', ''));
        $candidate = $requestedRedirect !== '' ? $requestedRedirect : url()->previous();

        if ($this->isSafeInternalRedirect($candidate)
            && ($requestedRedirect !== '' || ! $request->session()->has('url.intended'))) {
            $request->session()->put('url.intended', $candidate);
        }

        return view('auth.login');
    }

    private function isSafeInternalRedirect(string $url): bool
    {
        if ($url === '') {
            return false;
        }

        $appParts = parse_url(url('/'));
        $targetParts = parse_url($url);
        $sameOrigin = is_array($appParts)
            && is_array($targetParts)
            && ($targetParts['scheme'] ?? null) === ($appParts['scheme'] ?? null)
            && strtolower((string) ($targetParts['host'] ?? '')) === strtolower((string) ($appParts['host'] ?? ''))
            && ($targetParts['port'] ?? null) === ($appParts['port'] ?? null);

        if (! $sameOrigin) {
            return false;
        }

        if (rtrim($url, '/') === rtrim(url('/'), '/')) {
            return false;
        }

        $targetPath = $targetParts['path'] ?? '/';

        return ! (bool) preg_match('#^/(login|register|forgot-password|reset-password)(/|$)#', $targetPath);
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
