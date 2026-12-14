<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmailChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminSecurityController extends Controller
{
    public function __construct(private readonly EmailChangeService $emailChangeService) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $activeSessions = 0;
        if (Schema::hasTable('sessions')) {
            $activeSessions = DB::table('sessions')
                ->where('user_id', $user->user_id)
                ->count();
        }

        $pendingEmailChange = $this->emailChangeService->pendingFor($user);
        $resendWaitSeconds = ($pendingEmailChange && $pendingEmailChange->resend_available_at->isFuture())
            ? max(1, (int) ceil(now()->diffInSeconds($pendingEmailChange->resend_available_at, false)))
            : 0;

        return view('admin.security', [
            'user' => $user,
            'activeSessions' => $activeSessions,
            'pendingEmailChange' => $pendingEmailChange,
            'resendWaitSeconds' => $resendWaitSeconds,
        ]);
    }

    public function requestEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id'),
            ],
            'current_password' => ['required', 'string'],
        ]);

        $record = $this->emailChangeService->initiate($user, $validated['email'], $validated['current_password']);

        return redirect()->route('admin.security.edit')
            ->with('status', "Verification code sent to {$record->new_email}. Enter the 6-digit code below to confirm your email change.");
    }

    public function verifyEmailChange(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Please enter the 6-digit verification code.',
            'otp.digits' => 'The verification code must be exactly 6 digits.',
        ]);

        $newEmail = $this->emailChangeService->verify(
            $request->user(),
            $validated['otp'],
            $request->session()->getId()
        );

        $request->session()->regenerate();

        return redirect()->route('admin.security.edit')
            ->with('status', "Email verified and updated to {$newEmail}. All other active sessions were signed out.");
    }

    public function resendEmailOtp(Request $request): RedirectResponse
    {
        $record = $this->emailChangeService->resend($request->user());

        return redirect()->route('admin.security.edit')
            ->with('status', "A new 6-digit verification code has been sent to {$record->new_email}.");
    }

    public function cancelEmailChange(Request $request): RedirectResponse
    {
        $this->emailChangeService->cancel($request->user());

        return redirect()->route('admin.security.edit')
            ->with('status', 'Pending email change cancelled.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('passwordUpdate', [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(12)],
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password_hash)) {
            return back()->withErrors([
                'current_password' => 'Your current password is incorrect.',
            ], 'passwordUpdate');
        }

        $user->password_hash = Hash::make($validated['password']);
        $user->setRememberToken(Str::random(60));
        $user->save();

        $request->session()->regenerate();
        $currentSessionId = $request->session()->getId();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->user_id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        return back()->with('status', 'Password updated and all other active sessions for your account were signed out.');
    }

    public function logoutOtherSessions(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->setRememberToken(Str::random(60));
        $user->save();

        $currentSessionId = $request->session()->getId();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('user_id', $user->user_id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        return back()->with('status', 'Signed out of all other sessions for your account.');
    }

    public function logoutAllSessions(Request $request): RedirectResponse
    {
        User::query()->each(function (User $account): void {
            $account->setRememberToken(Str::random(60));
            $account->save();
        });

        $currentSessionId = $request->session()->getId();

        if (Schema::hasTable('sessions')) {
            DB::table('sessions')
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        return back()->with('status', 'All other user sessions and remember tokens across the application have been revoked.');
    }
}
