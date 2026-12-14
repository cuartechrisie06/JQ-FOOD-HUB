@extends('layouts.admin')
@section('title', 'Account Security')
@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold text-dark mb-1">Account Security</h1>
    <p class="text-muted small mb-0">Manage your sign-in email, password, and active sessions for the admin portal.</p>
</div>

@if($pendingEmailChange)
    @php($pendingExpired = $pendingEmailChange->expires_at->isPast())
    <div class="card {{ $pendingExpired ? 'border-danger' : 'border-warning' }} mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <h2 class="h5 fw-bold mb-0"><i class="bi bi-envelope-check {{ $pendingExpired ? 'text-danger' : 'text-warning' }} me-1" aria-hidden="true"></i> Verify Your New Email Address</h2>
                <span class="badge-status {{ $pendingExpired ? 'badge-danger' : 'badge-warning' }}">{{ $pendingExpired ? 'Code Expired' : 'Pending Verification' }}</span>
            </div>
            <p class="text-muted small mb-2">
                We sent a 6-digit verification code to <strong>{{ $pendingEmailChange->new_email }}</strong>.
                Your email remains <strong>{{ $user->email }}</strong> until this code is confirmed.
            </p>
            @if($pendingExpired)
                <div class="alert alert-warning small py-2 mb-3" role="alert">
                    <i class="bi bi-clock-history me-1" aria-hidden="true"></i>
                    This code expired at {{ $pendingEmailChange->expires_at->format('g:i A') }}. Click <strong>Resend Code</strong> below for a new code.
                </div>
            @else
                <p class="small text-muted mb-3">
                    <i class="bi bi-clock me-1" aria-hidden="true"></i>
                    Expires at <strong>{{ $pendingEmailChange->expires_at->format('g:i A') }}</strong> ({{ $pendingEmailChange->expires_at->diffForHumans() }}).
                </p>
            @endif

            <form method="POST" action="{{ route('admin.security.email.verify') }}" class="row g-3 align-items-end" data-once>
                @csrf
                <div class="col-md-5">
                    <label class="form-label" for="admin_email_otp">6-Digit Verification Code</label>
                    <input id="admin_email_otp" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" class="form-control @error('otp') is-invalid @enderror" name="otp" placeholder="000000" required>
                    @error('otp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-auto">
                    <button class="btn btn-jq" type="submit" @disabled($pendingExpired)>Confirm Email Change</button>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
                <form method="POST" action="{{ route('admin.security.email.resend') }}" data-once>
                    @csrf
                    <button class="btn btn-sm btn-outline-dark" type="submit" data-cooldown="{{ $resendWaitSeconds }}" data-cooldown-label="Resend Code" @disabled($resendWaitSeconds > 0)>
                        @if($resendWaitSeconds > 0)
                            Resend Code ({{ $resendWaitSeconds }}s)
                        @else
                            Resend Code
                        @endif
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.security.email.cancel') }}" data-confirm="Cancel the pending email change to {{ $pendingEmailChange->new_email }}?" data-confirm-label="Yes, cancel change" data-once>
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

                <form method="POST" action="{{ route('admin.security.email.request') }}" class="row g-3" data-once>
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label" for="new_email">New Email Address <span class="text-danger">*</span></label>
                        <input id="new_email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email_current_password">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <input id="email_current_password" type="password" class="form-control @error('current_password') is-invalid @enderror" name="current_password" required autocomplete="current-password" data-capslock-target="admin-email-capslock">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="email_current_password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div id="admin-email-capslock" class="form-text text-warning-emphasis" hidden><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i> Caps Lock is on.</div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-outline-dark" type="submit">
                            <i class="bi bi-envelope-arrow-up me-1" aria-hidden="true"></i> Send Verification Code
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

                <form method="POST" action="{{ route('admin.security.password') }}" class="row g-3" data-once>
                    @csrf
                    @method('PUT')
                    <div class="col-12">
                        <label class="form-label" for="current_password">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <input id="current_password" type="password" class="form-control @error('current_password', 'passwordUpdate') is-invalid @enderror" name="current_password" required autocomplete="current-password" data-capslock-target="admin-pw-capslock">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="current_password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                            @error('current_password', 'passwordUpdate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div id="admin-pw-capslock" class="form-text text-warning-emphasis" hidden><i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i> Caps Lock is on.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password">New Password <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <input id="password" type="password" class="form-control @error('password', 'passwordUpdate') is-invalid @enderror" name="password" minlength="12" required autocomplete="new-password">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                            @error('password', 'passwordUpdate')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-text">Minimum 12 characters.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirmation">Confirm New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" minlength="12" required autocomplete="new-password" data-password-confirm="password" data-match-feedback="admin-password-match-feedback">
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="password_confirmation" aria-label="Show confirm password" aria-pressed="false" title="Show confirm password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="form-text" id="admin-password-match-feedback" aria-live="polite"></div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-jq" type="submit">
                            <i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Update Password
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

                <form method="POST" action="{{ route('admin.security.logout-other-sessions') }}" data-confirm="Sign out all other devices signed in to your account?" data-confirm-label="Yes, sign out others" data-once>
                    @csrf
                    <button class="btn btn-outline-dark w-100" type="submit">
                        <i class="bi bi-box-arrow-left me-1" aria-hidden="true"></i> Sign Out Other Devices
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

                    <form method="POST" action="{{ route('admin.security.logout-all-sessions') }}" data-confirm="Sign out every other user across the site?" data-once>
                        @csrf
                        <button class="btn btn-outline-danger w-100" type="submit">
                            <i class="bi bi-exclamation-octagon me-1" aria-hidden="true"></i> Sign Out All Other Users
                        </button>
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
