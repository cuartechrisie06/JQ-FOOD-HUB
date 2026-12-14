<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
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

class CustomerAccountController extends Controller
{
    public function __construct(private readonly EmailChangeService $emailChangeService) {}

    public function edit(Request $request): View
    {
        $user = $request->user();
        $pendingEmailChange = $this->emailChangeService->pendingFor($user);
        $resendWaitSeconds = ($pendingEmailChange && $pendingEmailChange->resend_available_at->isFuture())
            ? max(1, (int) ceil(now()->diffInSeconds($pendingEmailChange->resend_available_at, false)))
            : 0;
        $pendingEmailExpired = $pendingEmailChange ? $pendingEmailChange->expires_at->isPast() : false;

        $activeSessions = 0;
        if (Schema::hasTable('sessions')) {
            $activeSessions = DB::table('sessions')
                ->where('user_id', $user->user_id)
                ->count();
        }

        return view('account.edit', [
            'user' => $user,
            'pendingEmailChange' => $pendingEmailChange,
            'pendingEmailExpired' => $pendingEmailExpired,
            'resendWaitSeconds' => $resendWaitSeconds,
            'activeSessions' => $activeSessions,
            'orderCount' => $user->orders()->count(),
            'reviewCount' => $user->reviews()->count(),
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $hasEmail = array_key_exists('email', $data);
        $requestedEmail = $hasEmail ? Str::lower(trim((string) $data['email'])) : Str::lower((string) $user->email);
        $currentPassword = (string) ($data['current_password'] ?? '');

        unset($data['email'], $data['current_password']);

        if (isset($data['address']) && trim((string) $data['address']) === '') {
            $data['address'] = null;
        }

        if ($data['customer_type'] !== 'Business') {
            $data['business_name'] = null;
        }

        $emailChangeRequested = $hasEmail && $requestedEmail !== Str::lower($user->email);
        if ($emailChangeRequested) {
            $this->emailChangeService->initiate($user, $requestedEmail, $currentPassword);
        }

        $profileFields = array_intersect_key($data, array_flip([
            'full_name',
            'phone',
            'address',
            'customer_type',
            'business_name',
        ]));

        $user->update($profileFields);

        if ($emailChangeRequested) {
            return redirect()->route('account.edit')
                ->with('status', "Profile details saved. To finish changing your email to {$requestedEmail}, enter the 6-digit verification code sent to {$requestedEmail}.");
        }

        return redirect()->route('account.edit')->with('status', 'Profile updated.');
    }

    public function requestEmailChange(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => [
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id'),
            ],
            'current_password' => ['required', 'string'],
        ], [
            'current_password.required' => 'Please enter your current password to request an email change.',
        ]);

        $record = $this->emailChangeService->initiate($user, $validated['email'], $validated['current_password']);

        return redirect()->route('account.edit')
            ->with('status', "Verification code sent to {$record->new_email}. Enter the 6-digit code above to confirm your email change.");
    }

    public function verifyEmail(Request $request): RedirectResponse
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

        return redirect()->route('account.edit')
            ->with('status', "Your email address has been verified and updated to {$newEmail}. All other active sessions were signed out.");
    }

    public function resendEmailOtp(Request $request): RedirectResponse
    {
        $record = $this->emailChangeService->resend($request->user());

        return redirect()->route('account.edit')
            ->with('status', "A new 6-digit verification code has been sent to {$record->new_email}.");
    }

    public function cancelEmailChange(Request $request): RedirectResponse
    {
        $this->emailChangeService->cancel($request->user());

        return redirect()->route('account.edit')
            ->with('status', 'Pending email change cancelled.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('passwordUpdate', [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'password.different' => 'Your new password must be different from your current password.',
        ]);

        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password_hash)) {
            return redirect()->route('account.edit')->withErrors([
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

        return redirect()->route('account.edit')
            ->with('status', 'Password updated and all other active sessions for your account were signed out.');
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

        return redirect()->route('account.edit')
            ->with('status', 'Signed out of all other devices for your account.');
    }
}
