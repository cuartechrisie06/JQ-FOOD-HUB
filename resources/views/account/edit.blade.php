@extends('layouts.public')
@section('title', 'Account Settings - JQ Food Hub')
@section('content')

@php($selectedCustomerType = old('customer_type', $user->customer_type ?? 'Individual'))

<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h2 fw-bold mb-1">Account Settings</h1>
        <p class="text-muted small mb-0">Manage your profile, default delivery address, email address, and account security.</p>
    </div>
</div>

@if($pendingEmailChange)
    <div class="card {{ $pendingEmailExpired ? 'border-danger' : 'border-warning' }} mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <h2 class="h5 fw-bold mb-0">
                    <i class="bi bi-envelope-check {{ $pendingEmailExpired ? 'text-danger' : 'text-warning' }} me-1" aria-hidden="true"></i>
                    Verify Your New Email Address
                </h2>
                @if($pendingEmailExpired)
                    <span class="badge-status badge-danger">Code Expired</span>
                @else
                    <span class="badge-status badge-warning">Pending Verification</span>
                @endif
            </div>

            <p class="text-muted small mb-2">
                We sent a 6-digit verification code to <strong>{{ $pendingEmailChange->new_email }}</strong>.
                Your email will remain <strong>{{ $user->email }}</strong> until you confirm this code.
            </p>

            @if($pendingEmailExpired)
                <div class="alert alert-warning small py-2 mb-3" role="alert">
                    <i class="bi bi-clock-history me-1" aria-hidden="true"></i>
                    This code expired at {{ $pendingEmailChange->expires_at->format('g:i A') }}. Click <strong>Resend Code</strong> below to get a fresh 6-digit code.
                </div>
            @else
                <p class="small text-muted mb-3">
                    <i class="bi bi-clock me-1" aria-hidden="true"></i>
                    Expires at <strong>{{ $pendingEmailChange->expires_at->format('g:i A') }}</strong> ({{ $pendingEmailChange->expires_at->diffForHumans() }}).
                </p>
            @endif

            @error('otp')
                <div class="alert alert-danger small py-2 mb-3" role="alert">
                    <i class="bi bi-exclamation-octagon-fill me-1" aria-hidden="true"></i> {{ $message }}
                </div>
            @enderror

            <form method="POST" action="{{ route('account.email.verify') }}" class="row g-3 align-items-end" data-once>
                @csrf
                <div class="col-md-5">
                    <label class="form-label" for="email_change_otp">6-Digit Verification Code</label>
                    <input id="email_change_otp"
                           type="text"
                           inputmode="numeric"
                           autocomplete="one-time-code"
                           pattern="[0-9]{6}"
                           maxlength="6"
                           class="form-control @error('otp') is-invalid @enderror"
                           name="otp"
                           placeholder="000000"
                           required>
                    @error('otp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-auto">
                    <button class="btn btn-jq" type="submit" @disabled($pendingEmailExpired)>Confirm Email Change</button>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
                <form method="POST" action="{{ route('account.email.resend') }}" data-once>
                    @csrf
                    <button class="btn btn-sm btn-outline-dark" type="submit" data-cooldown="{{ $resendWaitSeconds }}" data-cooldown-label="Resend Code" @disabled($resendWaitSeconds > 0)>
                        @if($resendWaitSeconds > 0)
                            Resend Code ({{ $resendWaitSeconds }}s)
                        @else
                            Resend Code
                        @endif
                    </button>
                </form>
                <form method="POST" action="{{ route('account.email.cancel') }}" data-confirm="Cancel the pending email change to {{ $pendingEmailChange->new_email }}?" data-confirm-label="Yes, cancel change">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit">Cancel Email Change</button>
                </form>
            </div>
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Profile & Delivery Details --}}
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-1">Profile &amp; Delivery Details</h2>
                <p class="text-muted small mb-4">Your contact number and default delivery address automatically pre-fill checkout.</p>

                @if($errors->hasAny(['full_name', 'phone', 'customer_type', 'business_name', 'address']))
                    <div class="alert alert-danger small mb-4" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1" aria-hidden="true"></i> Please fix the highlighted profile fields:</div>
                        <ul class="mb-0 ps-3">
                            @foreach(['full_name', 'phone', 'customer_type', 'business_name', 'address'] as $field)
                                @foreach($errors->get($field) as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('account.update') }}" class="row g-3" data-once>
                    @csrf
                    @method('PUT')

                    <div class="col-md-6">
                        <label class="form-label" for="full_name">Full Name <span class="text-danger">*</span></label>
                        <input id="full_name"
                               class="form-control @error('full_name') is-invalid @enderror"
                               name="full_name"
                               value="{{ old('full_name', $user->full_name) }}"
                               autocomplete="name"
                               maxlength="100"
                               required>
                        @error('full_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="phone">Phone Number <span class="text-danger">*</span></label>
                        <input id="phone"
                               type="tel"
                               inputmode="tel"
                               class="form-control @error('phone') is-invalid @enderror"
                               name="phone"
                               value="{{ old('phone', $user->phone) }}"
                               placeholder="0917 123 4567"
                               autocomplete="tel"
                               maxlength="20"
                               required>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="customer_type">Account Type <span class="text-danger">*</span></label>
                        <select id="customer_type"
                                class="form-select @error('customer_type') is-invalid @enderror"
                                name="customer_type"
                                data-customer-type
                                required>
                            <option value="Individual" @selected($selectedCustomerType === 'Individual')>Individual</option>
                            <option value="Business" @selected($selectedCustomerType === 'Business')>Business / Corporate</option>
                        </select>
                        @error('customer_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6" data-business-field @if($selectedCustomerType !== 'Business') hidden @endif>
                        <label class="form-label" for="business_name">Business Name <span class="text-danger">*</span></label>
                        <input id="business_name"
                               class="form-control @error('business_name') is-invalid @enderror"
                               name="business_name"
                               value="{{ old('business_name', $user->business_name) }}"
                               placeholder="Company or organization"
                               autocomplete="organization"
                               maxlength="100"
                               @if($selectedCustomerType === 'Business') required @endif>
                        @error('business_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="address">Default Delivery Address <span class="text-muted fw-normal small">(optional)</span></label>
                        <input id="address"
                               class="form-control @error('address') is-invalid @enderror"
                               name="address"
                               value="{{ old('address', $user->address) }}"
                               placeholder="House/Unit #, Street, Barangay, Tagum City"
                               autocomplete="street-address"
                               maxlength="255">
                        <div class="form-text">Pre-fills your delivery address during checkout. Leave blank if you prefer pickup.</div>
                        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-12 pt-1">
                        <button class="btn btn-jq" type="submit">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Save Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Change Email Address --}}
        <div class="card mb-4">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-1">Change Email Address</h2>
                <p class="text-muted small mb-4">
                    Current email: <strong>{{ $user->email }}</strong>. Changing your email requires your current password and confirming a 6-digit code sent to the new address.
                </p>

                @if($errors->hasAny(['email', 'current_password']))
                    <div class="alert alert-danger small mb-4" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1" aria-hidden="true"></i> Could not start email change:</div>
                        <ul class="mb-0 ps-3">
                            @foreach(['email', 'current_password'] as $field)
                                @foreach($errors->get($field) as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('account.email.request') }}" class="row g-3" data-once>
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label" for="new_email">New Email Address <span class="text-danger">*</span></label>
                        <input id="new_email"
                               type="email"
                               class="form-control @error('email') is-invalid @enderror"
                               name="email"
                               value="{{ old('email') }}"
                               placeholder="new-email@example.com"
                               autocomplete="email"
                               maxlength="100"
                               required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="email_current_password">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <input id="email_current_password"
                                   type="password"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   name="current_password"
                                   autocomplete="current-password"
                                   data-capslock-target="email-capslock-warning"
                                   required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="email_current_password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div id="email-capslock-warning" class="form-text text-warning-emphasis" hidden>
                            <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i> Caps Lock is on.
                        </div>
                    </div>

                    <div class="col-12 pt-1">
                        <button class="btn btn-outline-dark" type="submit">
                            <i class="bi bi-envelope-arrow-up me-1" aria-hidden="true"></i> Send Verification Code
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Change Password --}}
        <div class="card">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-1">Change Password</h2>
                <p class="text-muted small mb-4">
                    Use a strong password of at least 8 characters. Updating your password automatically signs out all other active devices.
                </p>

                @if($errors->passwordUpdate->any())
                    <div class="alert alert-danger small mb-4" role="alert">
                        <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1" aria-hidden="true"></i> Could not update password:</div>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->passwordUpdate->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('account.password.update') }}" class="row g-3" data-once>
                    @csrf
                    @method('PUT')

                    <div class="col-12">
                        <label class="form-label" for="pw_current_password">Current Password <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <input id="pw_current_password"
                                   type="password"
                                   class="form-control @if($errors->passwordUpdate->has('current_password')) is-invalid @endif"
                                   name="current_password"
                                   autocomplete="current-password"
                                   data-capslock-target="pw-capslock-warning"
                                   required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="pw_current_password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                            @if($errors->passwordUpdate->has('current_password'))
                                <div class="invalid-feedback">{{ $errors->passwordUpdate->first('current_password') }}</div>
                            @endif
                        </div>
                        <div id="pw-capslock-warning" class="form-text text-warning-emphasis" hidden>
                            <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i> Caps Lock is on.
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="new_password">New Password <span class="text-danger">*</span></label>
                        <div class="input-group has-validation">
                            <input id="new_password"
                                   type="password"
                                   class="form-control @if($errors->passwordUpdate->has('password')) is-invalid @endif"
                                   name="password"
                                   minlength="8"
                                   placeholder="Min. 8 characters"
                                   autocomplete="new-password"
                                   required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="new_password" aria-label="Show password" aria-pressed="false" title="Show password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                            @if($errors->passwordUpdate->has('password'))
                                <div class="invalid-feedback">{{ $errors->passwordUpdate->first('password') }}</div>
                            @endif
                        </div>
                        <div class="form-text">At least 8 characters and different from your current password.</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label" for="new_password_confirmation">Confirm New Password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input id="new_password_confirmation"
                                   type="password"
                                   class="form-control"
                                   name="password_confirmation"
                                   minlength="8"
                                   placeholder="Re-enter new password"
                                   autocomplete="new-password"
                                   data-password-confirm="new_password"
                                   data-match-feedback="account-password-match-feedback"
                                   required>
                            <button class="btn btn-outline-secondary" type="button" data-password-toggle="new_password_confirmation" aria-label="Show confirm password" aria-pressed="false" title="Show confirm password">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="form-text" id="account-password-match-feedback" aria-live="polite"></div>
                    </div>

                    <div class="col-12 pt-1">
                        <button class="btn btn-jq" type="submit">
                            <i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Update Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Sidebar: Account Overview & Active Sessions --}}
    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <div class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold text-white flex-shrink-0" style="width:48px;height:48px;background:var(--jq-black);font-size:1.1rem;" aria-hidden="true">
                        {{ strtoupper(substr($user->full_name, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="fw-bold text-truncate">{{ $user->full_name }}</div>
                        <div class="small text-muted text-truncate">{{ $user->email }}</div>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge-status badge-success">{{ $user->status }}</span>
                    <span class="badge-status badge-secondary">{{ $user->customer_type }}</span>
                </div>

                @if($user->created_at)
                    <p class="small text-muted mb-3">
                        <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                        Member since {{ $user->created_at->format('M j, Y') }}
                    </p>
                @endif

                <div class="d-grid gap-2 pt-2 border-top">
                    <a class="btn btn-sm btn-outline-dark d-flex justify-content-between align-items-center" href="{{ route('orders.index') }}">
                        <span><i class="bi bi-receipt me-2" aria-hidden="true"></i>My Orders</span>
                        <span class="badge bg-dark rounded-pill">{{ $orderCount }}</span>
                    </a>
                    <a class="btn btn-sm btn-outline-dark d-flex justify-content-between align-items-center" href="{{ route('reviews.mine') }}">
                        <span><i class="bi bi-star me-2" aria-hidden="true"></i>My Reviews</span>
                        <span class="badge bg-dark rounded-pill">{{ $reviewCount }}</span>
                    </a>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h5 fw-bold mb-1">Active Sessions</h2>
                <p class="text-muted small mb-3">
                    Signed in as <strong>{{ $user->email }}</strong>@if($activeSessions > 0) ({{ $activeSessions }} active {{ \Illuminate\Support\Str::plural('session', $activeSessions) }})@endif.
                    If you signed in on a shared phone or computer, you can sign out all other devices here.
                </p>

                <form method="POST" action="{{ route('account.logout-other-sessions') }}" data-confirm="Sign out all other devices signed in to your account?" data-confirm-label="Yes, sign out others" data-once>
                    @csrf
                    <button class="btn btn-outline-dark w-100" type="submit">
                        <i class="bi bi-box-arrow-left me-1" aria-hidden="true"></i> Sign Out Other Devices
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
