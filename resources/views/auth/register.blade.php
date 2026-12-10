@extends('layouts.public')
@section('title', 'Create Account - JQ Food Hub')
@section('content')

@php($selectedCustomerType = old('customer_type', 'Individual'))

<div class="row justify-content-center py-3 py-md-4">
    <div class="col-lg-10 col-xl-9">
        <div class="card overflow-hidden">
            <div class="row g-0">
                {{-- Brand & Benefits Panel (visible on desktop, concise banner on mobile) --}}
                <div class="col-lg-5 d-flex flex-column justify-content-between p-4 p-md-5 text-white" style="background: var(--jq-black);">
                    <div>
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <img src="{{ asset('images/logo.png') }}" alt="JQ Food Hub Logo" class="logo-badge logo-badge-lg" width="72" height="72">
                            <div>
                                <div class="fw-extrabold fs-5 text-warning">JQ Food Hub</div>
                                <div class="small text-white-50">Mankilam, Tagum City</div>
                            </div>
                        </div>

                        <h2 class="h4 fw-bold text-white mb-2">Order fresh lumpia &amp; book catering in minutes</h2>
                        <p class="small text-white-50 mb-4">
                            Create your customer account for faster checkout, real-time order tracking, and direct catering reservations.
                        </p>

                        <ul class="list-unstyled small mb-0 d-grid gap-3">
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-bag-check-fill text-warning fs-6 mt-1" aria-hidden="true"></i>
                                <span><strong class="text-white d-block">Faster Repeat Orders</strong>Save your default delivery address and contact details.</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-calendar2-heart-fill text-warning fs-6 mt-1" aria-hidden="true"></i>
                                <span><strong class="text-white d-block">Live Catering Calendar</strong>Check open event dates and reserve food packages online.</span>
                            </li>
                            <li class="d-flex align-items-start gap-2">
                                <i class="bi bi-receipt-cutoff text-warning fs-6 mt-1" aria-hidden="true"></i>
                                <span><strong class="text-white d-block">Track Status &amp; Payments</strong>Upload payment proofs securely and follow every order update.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="pt-4 mt-4 border-top border-secondary border-opacity-25 small text-white-50 d-none d-lg-block">
                        <i class="bi bi-shield-check text-warning me-1" aria-hidden="true"></i>
                        Your details are used only to fulfill your orders and catering bookings.
                    </div>
                </div>

                {{-- Registration Form --}}
                <div class="col-lg-7 p-4 p-md-5 bg-white">
                    <div class="mb-4">
                        <h1 class="h3 fw-bold text-dark mb-1">Create Customer Account</h1>
                        <p class="text-muted small mb-0">Fill in your details below to get started.</p>
                    </div>

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show small mb-4" role="alert">
                            <div class="fw-bold mb-1"><i class="bi bi-exclamation-octagon-fill me-1" aria-hidden="true"></i> Please fix the highlighted fields:</div>
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register') }}" class="row g-3" data-once data-register-form>
                        @csrf

                        <div class="col-12">
                            <label class="form-label" for="full_name">Full Name <span class="text-danger">*</span></label>
                            <input id="full_name"
                                   class="form-control @error('full_name') is-invalid @enderror"
                                   name="full_name"
                                   value="{{ old('full_name') }}"
                                   placeholder="Juan Dela Cruz"
                                   autocomplete="name"
                                   maxlength="100"
                                   required>
                            @error('full_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="email">Email Address <span class="text-danger">*</span></label>
                            <input id="email"
                                   type="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   name="email"
                                   value="{{ old('email') }}"
                                   placeholder="juan@example.com"
                                   autocomplete="email"
                                   maxlength="100"
                                   required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="phone">Phone Number <span class="text-danger">*</span></label>
                            <input id="phone"
                                   type="tel"
                                   inputmode="tel"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   name="phone"
                                   value="{{ old('phone') }}"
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
                                   value="{{ old('business_name') }}"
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
                                   value="{{ old('address') }}"
                                   placeholder="House/Unit #, Street, Barangay, Tagum City"
                                   autocomplete="street-address"
                                   maxlength="255">
                            <div class="form-text">Pre-fills your delivery address during checkout. You can update it anytime.</div>
                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="password">Password <span class="text-danger">*</span></label>
                            <div class="input-group has-validation">
                                <input id="password"
                                       type="password"
                                       class="form-control @error('password') is-invalid @enderror"
                                       name="password"
                                       placeholder="Min. 8 chars"
                                       autocomplete="new-password"
                                       minlength="8"
                                       required>
                                <button class="btn btn-outline-secondary" type="button" data-password-toggle="password" aria-label="Show password">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-text" id="password-hint">At least 8 characters.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label" for="password_confirmation">Confirm Password <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input id="password_confirmation"
                                       type="password"
                                       class="form-control"
                                       name="password_confirmation"
                                       placeholder="Confirm password"
                                       autocomplete="new-password"
                                       minlength="8"
                                       required>
                                <button class="btn btn-outline-secondary" type="button" data-password-toggle="password_confirmation" aria-label="Show confirm password">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="form-text" id="password-match-feedback" aria-live="polite"></div>
                        </div>

                        <div class="col-12 pt-2">
                            <button class="btn btn-jq btn-lg w-100 py-2 mb-2" type="submit">
                                <i class="bi bi-envelope-check" aria-hidden="true"></i> Continue &amp; Send Verification Code
                            </button>
                            <p class="text-center text-muted small mb-0">
                                We'll send a 6-digit OTP to your email to verify your account.
                            </p>
                        </div>

                        <div class="col-12 text-center pt-2 border-top">
                            <span class="small text-muted">Already have an account?</span>
                            <a class="small fw-bold text-danger text-decoration-none ms-1" href="{{ route('login') }}">Sign In</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
