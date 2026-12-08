@extends('layouts.admin')
@section('title', 'Account Security')
@section('content')
<h1 class="h3 mb-4">Account Security</h1>

@if($pendingEmailChange)
    <div class="card border-warning mb-4">
        <div class="card-body">
            <h2 class="h5 fw-bold mb-1"><i class="bi bi-envelope-check text-warning me-1"></i> Verify Your New Email Address</h2>
            <p class="text-muted small mb-3">
                We sent a 6-digit verification code to <strong>{{ $pendingEmailChange->new_email }}</strong>.
                Your email remains <strong>{{ $user->email }}</strong> until this code is confirmed.
            </p>

            <form method="POST" action="{{ route('admin.security.email.verify') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-5">
                    <label class="form-label" for="admin_email_otp">6-Digit Verification Code</label>
                    <input id="admin_email_otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="form-control" name="otp" placeholder="000000" required>
                </div>
                <div class="col-md-auto">
                    <button class="btn btn-jq" type="submit">Confirm Email Change</button>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
                <form method="POST" action="{{ route('admin.security.email.resend') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-dark" type="submit" data-cooldown="{{ $resendWaitSeconds }}" data-cooldown-label="Resend Code" @disabled($resendWaitSeconds > 0)>
                        @if($resendWaitSeconds > 0)
                            Resend Code ({{ $resendWaitSeconds }}s)
                        @else
                            Resend Code
                        @endif
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.security.email.cancel') }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit">Cancel Email Change</button>
                </form>
            </div>
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-1">Change Email Address</h2>
                <p class="text-muted small mb-4">
                    Current email: <strong>{{ $user->email }}</strong>. Changing your email requires your current password and confirming a 6-digit verification code sent to the new address.
                </p>

                <form method="POST" action="{{ route('admin.security.email.request') }}" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label" for="new_email">New Email Address</label>
                        <input id="new_email" type="email" class="form-control" name="email" value="{{ old('email') }}" required autocomplete="email">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email_current_password">Current Password</label>
                        <div class="input-group">
                            <input id="email_current_password" type="password" class="form-control" name="current_password" required autocomplete="current-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="email_current_password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-outline-dark" type="submit">
                            <i class="bi bi-envelope-arrow-up me-1"></i> Send Verification Code
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-1">Change Password</h2>
                <p class="text-muted small mb-4">
                    Use a unique password of at least 12 characters. Changing your password will automatically sign out all other active sessions for your account.
                </p>

                <form method="POST" action="{{ route('admin.security.password') }}" class="row g-3">
                    @csrf
                    @method('PUT')
                    <div class="col-12">
                        <label class="form-label" for="current_password">Current Password</label>
                        <div class="input-group">
                            <input id="current_password" type="password" class="form-control" name="current_password" required autocomplete="current-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="current_password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password">New Password</label>
                        <div class="input-group">
                            <input id="password" type="password" class="form-control" name="password" minlength="12" required autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="form-text">Minimum 12 characters.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirmation">Confirm New Password</label>
                        <div class="input-group">
                            <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" minlength="12" required autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="password_confirmation" aria-label="Show confirm password" aria-pressed="false" title="Show confirm password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-jq" type="submit">
                            <i class="bi bi-shield-lock me-1"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-1">Active Sessions</h2>
                <p class="text-muted small mb-3">
                    Signed in as <strong>{{ $user->email }}</strong>
                    @if($activeSessions > 0)
                        ({{ $activeSessions }} active {{ \Illuminate\Support\Str::plural('session', $activeSessions) }}).
                    @endif
                </p>

                <form method="POST" action="{{ route('admin.security.logout-other-sessions') }}">
                    @csrf
                    <button class="btn btn-outline-dark w-100" type="submit">
                        <i class="bi bi-box-arrow-left me-1"></i> Sign Out Other Devices
                    </button>
                </form>
            </div>
        </div>

        @if($user->role->role_name === 'Owner')
            <div class="card border-danger">
                <div class="card-body">
                    <h2 class="h5 fw-bold text-danger mb-1">Emergency Session Reset</h2>
                    <p class="text-muted small mb-3">
                        Immediately revoke all active sessions and remember-me tokens for every user across the entire site (except your current browser).
                    </p>

                    <form method="POST" action="{{ route('admin.security.logout-all-sessions') }}" data-confirm="Sign out every other user across the site?">
                        @csrf
                        <button class="btn btn-outline-danger w-100" type="submit">
                            <i class="bi bi-exclamation-octagon me-1"></i> Sign Out All Other Users
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
