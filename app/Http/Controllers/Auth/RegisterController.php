<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Mail\RegistrationOtpMail;
use App\Models\RegistrationOtp;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RegisterController extends Controller
{
    private const OTP_EXPIRY_MINUTES = 10;

    private const RESEND_COOLDOWN_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $email = strtolower(trim($request->validated('email')));
        $existingPending = RegistrationOtp::where('email', $email)->first();
        if ($existingPending && $existingPending->resend_available_at->isFuture()) {
            $seconds = max(1, (int) ceil(now()->diffInSeconds($existingPending->resend_available_at, false)));

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => "A verification code was just sent. Please wait {$seconds} second(s) before trying again."]);
        }

        $address = trim((string) $request->validated('address'));
        $customerType = $request->validated('customer_type');
        $otp = $this->generateOtp();
        $sessionToken = Str::random(40);

        $payload = [
            'session_token' => $sessionToken,
            'full_name' => $request->validated('full_name'),
            'email' => $email,
            'phone' => $request->validated('phone'),
            'password_hash' => Hash::make($request->validated('password')),
            'address' => $address !== '' ? $address : null,
            'customer_type' => $customerType,
            'business_name' => $customerType === 'Business'
                ? $request->validated('business_name')
                : null,
        ];

        RegistrationOtp::updateOrCreate(
            ['email' => $email],
            [
                'otp_hash' => Hash::make($otp),
                'payload' => $payload,
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS),
            ]
        );

        try {
            Mail::to($email)->send(new RegistrationOtpMail($payload['full_name'], $otp, self::OTP_EXPIRY_MINUTES));
        } catch (Throwable $exception) {
            Log::error('Failed to send registration OTP email.', [
                'email' => $email,
                'error' => $exception->getMessage(),
            ]);

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => 'We could not send the verification email right now. Please try again shortly.']);
        }

        $request->session()->put('pending_registration_email', $email);
        $request->session()->put('pending_registration_token', $sessionToken);

        return redirect()->route('register.verify.form')
            ->with('status', 'We sent a 6-digit verification code to your email. Enter it below to finish creating your account.');
    }

    public function showVerifyForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('pending_registration_email');
        if (! $email) {
            return redirect()->route('register')
                ->withErrors(['email' => 'Please fill out the registration form first to receive a verification code.']);
        }

        $record = RegistrationOtp::where('email', $email)->first();
        if (! $record) {
            $request->session()->forget(['pending_registration_email', 'pending_registration_token']);

            return redirect()->route('register')
                ->withErrors(['email' => 'Your verification session has expired. Please register again.']);
        }

        $resendWaitSeconds = $record->resend_available_at->isFuture()
            ? (int) ceil(now()->diffInSeconds($record->resend_available_at, false))
            : 0;

        return view('auth.verify-otp', [
            'email' => $email,
            'expiresAt' => $record->expires_at,
            'resendWaitSeconds' => max(0, $resendWaitSeconds),
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Please enter the 6-digit verification code.',
            'otp.digits' => 'The verification code must be exactly 6 digits.',
        ]);

        $email = $request->session()->get('pending_registration_email');
        $sessionToken = (string) $request->session()->get('pending_registration_token', '');
        if (! $email) {
            return redirect()->route('register')
                ->withErrors(['email' => 'Your verification session has expired. Please register again.']);
        }

        $result = DB::transaction(function () use ($email, $sessionToken, $validated) {
            $record = RegistrationOtp::where('email', $email)->lockForUpdate()->first();

            if (! $record) {
                return ['error' => 'No pending verification found. Please register again.'];
            }

            $storedToken = (string) ($record->payload['session_token'] ?? '');
            if ($storedToken !== '' && ($sessionToken === '' || ! hash_equals($storedToken, $sessionToken))) {
                return ['error' => 'This verification session is no longer valid. Please register again.'];
            }

            if ($record->expires_at->isPast()) {
                return ['error' => 'This verification code has expired. Please click Resend Code to get a new one.'];
            }

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                return ['error' => 'Too many incorrect attempts. Please click Resend Code to request a new code.'];
            }

            if (! Hash::check($validated['otp'], $record->otp_hash)) {
                $record->increment('attempts');
                $remaining = max(0, self::MAX_ATTEMPTS - $record->attempts);

                return [
                    'error' => $remaining > 0
                        ? "Incorrect verification code. {$remaining} attempt(s) remaining."
                        : 'Too many incorrect attempts. Please click Resend Code to request a new code.',
                ];
            }

            if (User::where('email', $email)->exists()) {
                $record->delete();

                return ['error' => 'An account with this email already exists. Please sign in instead.'];
            }

            $customerRole = Role::where('role_name', 'Customer')->firstOrFail();
            $payload = $record->payload;

            $user = User::create([
                'role_id' => $customerRole->role_id,
                'full_name' => $payload['full_name'],
                'email' => $payload['email'],
                'phone' => $payload['phone'],
                'password_hash' => $payload['password_hash'],
                'address' => $payload['address'] ?? null,
                'customer_type' => $payload['customer_type'],
                'business_name' => $payload['business_name'] ?? null,
                'status' => 'Active',
                'created_at' => now(),
            ]);

            $record->delete();

            return ['user' => $user];
        });

        if (isset($result['error'])) {
            throw ValidationException::withMessages(['otp' => $result['error']]);
        }

        $user = $result['user'];

        $request->session()->forget(['pending_registration_email', 'pending_registration_token']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('status', 'Email verified! Welcome to JQ Food Hub.');
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $email = $request->session()->get('pending_registration_email');
        if (! $email) {
            return redirect()->route('register')
                ->withErrors(['email' => 'Your verification session has expired. Please register again.']);
        }

        $record = RegistrationOtp::where('email', $email)->first();
        if (! $record) {
            $request->session()->forget(['pending_registration_email', 'pending_registration_token']);

            return redirect()->route('register')
                ->withErrors(['email' => 'Your verification session has expired. Please register again.']);
        }

        if ($record->resend_available_at->isFuture()) {
            $seconds = max(1, (int) ceil(now()->diffInSeconds($record->resend_available_at, false)));

            return back()->withErrors([
                'otp' => "Please wait {$seconds} second(s) before requesting a new code.",
            ]);
        }

        $otp = $this->generateOtp();
        $record->update([
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
            'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS),
        ]);

        try {
            Mail::to($email)->send(new RegistrationOtpMail($record->payload['full_name'] ?? 'Customer', $otp, self::OTP_EXPIRY_MINUTES));
        } catch (Throwable $exception) {
            Log::error('Failed to resend registration OTP email.', [
                'email' => $email,
                'error' => $exception->getMessage(),
            ]);

            return back()->withErrors([
                'otp' => 'We could not resend the verification email right now. Please try again shortly.',
            ]);
        }

        return back()->with('status', 'A new 6-digit verification code has been sent to your email.');
    }

    private function generateOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
