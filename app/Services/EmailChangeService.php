<?php

namespace App\Services;

use App\Mail\EmailChangeOtpMail;
use App\Models\EmailChangeOtp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class EmailChangeService
{
    public const OTP_EXPIRY_MINUTES = 10;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const MAX_ATTEMPTS = 5;

    public function pendingFor(User $user): ?EmailChangeOtp
    {
        return EmailChangeOtp::where('user_id', $user->user_id)->first();
    }

    public function initiate(User $user, string $newEmail, string $currentPassword): EmailChangeOtp
    {
        $normalizedEmail = Str::lower(trim($newEmail));

        if (! Hash::check($currentPassword, $user->password_hash)) {
            throw ValidationException::withMessages([
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

        if ($normalizedEmail === Str::lower($user->email)) {
            throw ValidationException::withMessages([
                'email' => 'The new email address must be different from your current email.',
            ]);
        }

        if (User::where('email', $normalizedEmail)->where('user_id', '!=', $user->user_id)->exists()) {
            throw ValidationException::withMessages([
                'email' => 'This email address is already in use by another account.',
            ]);
        }

        $existing = EmailChangeOtp::where('user_id', $user->user_id)->first();
        if ($existing && $existing->resend_available_at->isFuture()) {
            $seconds = max(1, (int) ceil(now()->diffInSeconds($existing->resend_available_at, false)));

            throw ValidationException::withMessages([
                'email' => "Please wait {$seconds} second(s) before requesting another email verification code.",
            ]);
        }

        $otp = $this->generateOtp();

        $record = EmailChangeOtp::updateOrCreate(
            ['user_id' => $user->user_id],
            [
                'new_email' => $normalizedEmail,
                'otp_hash' => Hash::make($otp),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS),
            ]
        );

        try {
            Mail::to($normalizedEmail)->send(new EmailChangeOtpMail(
                $user->full_name,
                $normalizedEmail,
                $otp,
                self::OTP_EXPIRY_MINUTES
            ));
        } catch (Throwable $exception) {
            $record->delete();

            Log::error('Failed to send email change OTP.', [
                'user_id' => $user->user_id,
                'new_email' => $normalizedEmail,
                'error' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'email' => 'We could not send the verification code right now. Your email was not changed.',
            ]);
        }

        return $record;
    }

    public function verify(User $user, string $otp, ?string $currentSessionId = null): string
    {
        $result = DB::transaction(function () use ($user, $otp, $currentSessionId) {
            $record = EmailChangeOtp::where('user_id', $user->user_id)
                ->lockForUpdate()
                ->first();

            if (! $record) {
                return ['error' => 'No pending email change request was found. Please start again.'];
            }

            if ($record->expires_at->isPast()) {
                return ['error' => 'This verification code has expired. Please request a new code.'];
            }

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                return ['error' => 'Too many incorrect attempts. Please click Resend Code to get a new code.'];
            }

            if (! Hash::check($otp, $record->otp_hash)) {
                $record->increment('attempts');
                $remaining = max(0, self::MAX_ATTEMPTS - $record->attempts);

                return [
                    'error' => $remaining > 0
                        ? "Incorrect verification code. {$remaining} attempt(s) remaining."
                        : 'Too many incorrect attempts. Please click Resend Code to get a new code.',
                ];
            }

            $lockedUser = User::where('user_id', $user->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (User::where('email', $record->new_email)->where('user_id', '!=', $lockedUser->user_id)->exists()) {
                $record->delete();

                return ['error' => 'This email address is no longer available. Please choose another email.'];
            }

            $newEmail = $record->new_email;
            $lockedUser->email = $newEmail;
            $lockedUser->setRememberToken(Str::random(60));
            $lockedUser->save();

            $record->delete();

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')
                    ->where('user_id', $lockedUser->user_id)
                    ->when($currentSessionId !== null, fn ($q) => $q->where('id', '!=', $currentSessionId))
                    ->delete();
            }

            return ['email' => $newEmail];
        });

        if (isset($result['error'])) {
            throw ValidationException::withMessages(['otp' => $result['error']]);
        }

        return $result['email'];
    }

    public function resend(User $user): EmailChangeOtp
    {
        $record = EmailChangeOtp::where('user_id', $user->user_id)->first();
        if (! $record) {
            throw ValidationException::withMessages([
                'otp' => 'No pending email change request was found.',
            ]);
        }

        if ($record->resend_available_at->isFuture()) {
            $seconds = max(1, (int) ceil(now()->diffInSeconds($record->resend_available_at, false)));

            throw ValidationException::withMessages([
                'otp' => "Please wait {$seconds} second(s) before requesting a new code.",
            ]);
        }

        $previous = [
            'otp_hash' => $record->otp_hash,
            'attempts' => $record->attempts,
            'expires_at' => $record->expires_at,
            'resend_available_at' => $record->resend_available_at,
        ];

        $otp = $this->generateOtp();
        $record->update([
            'otp_hash' => Hash::make($otp),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
            'resend_available_at' => now()->addSeconds(self::RESEND_COOLDOWN_SECONDS),
        ]);

        try {
            Mail::to($record->new_email)->send(new EmailChangeOtpMail(
                $user->full_name,
                $record->new_email,
                $otp,
                self::OTP_EXPIRY_MINUTES
            ));
        } catch (Throwable $exception) {
            $record->update($previous);

            Log::error('Failed to resend email change OTP.', [
                'user_id' => $user->user_id,
                'new_email' => $record->new_email,
                'error' => $exception->getMessage(),
            ]);

            throw ValidationException::withMessages([
                'otp' => 'We could not resend the verification code right now. Please try again shortly.',
            ]);
        }

        return $record;
    }

    public function cancel(User $user): void
    {
        EmailChangeOtp::where('user_id', $user->user_id)->delete();
    }

    private function generateOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
