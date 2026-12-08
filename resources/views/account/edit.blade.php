@extends('layouts.public')
@section('title', 'My Account')
@section('content')
<h1 class="h2 mb-4">My Account</h1>

@if($pendingEmailChange)
    <div class="card border-warning mb-4">
        <div class="card-body">
            <h2 class="h5 fw-bold mb-1"><i class="bi bi-envelope-check text-warning me-1"></i> Verify Your New Email Address</h2>
            <p class="text-muted small mb-3">
                We sent a 6-digit verification code to <strong>{{ $pendingEmailChange->new_email }}</strong>.
                Your email will remain <strong>{{ $user->email }}</strong> until you confirm this code.
            </p>

            <form method="POST" action="{{ route('account.email.verify') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-5">
                    <label class="form-label" for="email_change_otp">6-Digit Verification Code</label>
                    <input id="email_change_otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="form-control" name="otp" placeholder="000000" required>
                </div>
                <div class="col-md-auto">
                    <button class="btn btn-jq" type="submit">Confirm Email Change</button>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top">
                <form method="POST" action="{{ route('account.email.resend') }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-dark" type="submit" data-cooldown="{{ $resendWaitSeconds }}" data-cooldown-label="Resend Code" @disabled($resendWaitSeconds > 0)>
                        @if($resendWaitSeconds > 0)
                            Resend Code ({{ $resendWaitSeconds }}s)
                        @else
                            Resend Code
                        @endif
                    </button>
                </form>
                <form method="POST" action="{{ route('account.email.cancel') }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger" type="submit">Cancel Email Change</button>
                </form>
            </div>
        </div>
    </div>
@endif

<div class="card"><div class="card-body">
<form method="POST" action="{{ route('account.update') }}">
    @csrf @method('PUT')
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="full_name">Full Name</label><input class="form-control" id="full_name" name="full_name" value="{{ old('full_name', $user->full_name) }}" required></div>
        <div class="col-md-6">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
            <div class="form-text">Changing your email requires your current password and a 6-digit verification code sent to the new address.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="current_password">Current Password <span class="text-muted small">(required only to change email)</span></label>
            <div class="input-group">
                <input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password">
                <button class="btn btn-outline-secondary" type="button" data-password-toggle="current_password" aria-label="Show password" aria-pressed="false" title="Show password">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        <div class="col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" required></div>
        <div class="col-md-6"><label class="form-label" for="customer_type">Customer Type</label><select class="form-select" id="customer_type" name="customer_type" required><option value="Individual" @selected(old('customer_type', $user->customer_type) === 'Individual')>Individual</option><option value="Business" @selected(old('customer_type', $user->customer_type) === 'Business')>Business</option></select></div>
        <div class="col-md-6"><label class="form-label" for="business_name">Business Name</label><input class="form-control" id="business_name" name="business_name" value="{{ old('business_name', $user->business_name) }}"></div>
        <div class="col-12"><label class="form-label" for="address">Default Delivery Address</label><input class="form-control" id="address" name="address" value="{{ old('address', $user->address) }}" maxlength="255"></div>
        <div class="col-12"><button class="btn btn-jq">Save Profile</button></div>
    </div>
</form>
</div></div>
@endsection
