<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Services\EmailChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerAccountController extends Controller
{
    public function __construct(private readonly EmailChangeService $emailChangeService) {}

    public function edit(): View
    {
        $user = auth()->user();
        $pendingEmailChange = $this->emailChangeService->pendingFor($user);
        $resendWaitSeconds = ($pendingEmailChange && $pendingEmailChange->resend_available_at->isFuture())
            ? max(1, (int) ceil(now()->diffInSeconds($pendingEmailChange->resend_available_at, false)))
            : 0;

        return view('account.edit', [
            'user' => $user,
            'pendingEmailChange' => $pendingEmailChange,
            'resendWaitSeconds' => $resendWaitSeconds,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $requestedEmail = Str::lower(trim($data['email']));
        $currentPassword = (string) ($data['current_password'] ?? '');

        unset($data['email'], $data['current_password']);

        if ($data['customer_type'] !== 'Business') {
            $data['business_name'] = null;
        }

        $emailChangeRequested = $requestedEmail !== Str::lower($user->email);
        if ($emailChangeRequested) {
            $this->emailChangeService->initiate($user, $requestedEmail, $currentPassword);
        }

        $user->update($data);

        if ($emailChangeRequested) {
            return redirect()->route('account.edit')
                ->with('status', "Profile details saved. To finish changing your email to {$requestedEmail}, enter the 6-digit verification code sent to {$requestedEmail}.");
        }

        return redirect()->route('account.edit')->with('status', 'Profile updated.');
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
            ->with('status', "Your email address has been verified and updated to {$newEmail}.");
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
}
