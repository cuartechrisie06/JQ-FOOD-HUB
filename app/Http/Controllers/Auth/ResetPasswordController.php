<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->email]);
    }

    public function store(Request $request): RedirectResponse
    {
        $email = Str::lower(trim((string) $request->input('email')));
        $request->merge(['email' => $email]);

        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $targetUser = User::with('role')->where('email', $email)->first();
        $tokenIsValid = $targetUser
            && Password::broker()->tokenExists($targetUser, (string) $request->input('token'));

        // Only apply role-specific password rules after verifying the reset token so
        // unauthenticated attackers cannot probe whether an email belongs to staff or an inactive account.
        if (! $tokenIsValid || $targetUser->status !== 'Active') {
            return back()->withErrors(['email' => __(Password::INVALID_TOKEN)])->onlyInput('email');
        }

        $isStaff = in_array($targetUser->role?->role_name, ['Admin', 'Owner'], true);
        if ($isStaff) {
            $request->validate([
                'password' => ['required', 'confirmed', PasswordRule::min(12)],
            ]);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->password_hash = Hash::make($password);
                $user->setRememberToken(Str::random(60));
                $user->save();

                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $user->user_id)->delete();
                }

                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
