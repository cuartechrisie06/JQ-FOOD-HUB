@extends('layouts.public')
@section('title', 'Reset Password - JQ Food Hub')
@section('content')

<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5 col-xl-4">
        <div class="card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('images/logo.png') }}" alt="JQ Food Hub Logo" class="logo-badge logo-badge-lg shadow-sm mx-auto mb-3" width="72" height="72">
                <h1 class="h4 fw-bold text-dark mb-1">Choose a New Password</h1>
                <p class="text-muted small mb-0">Enter your new password below to regain access.</p>
            </div>

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show small mb-4" role="alert">
                    @foreach($errors->all() as $error)
                        <div><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i> {{ $error }}</div>
                    @endforeach
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" data-once>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div class="mb-3">
                    <label class="form-label" for="email">Email Address</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted" aria-hidden="true"></i></span>
                        <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="password">New Password</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text bg-light"><i class="bi bi-lock text-muted" aria-hidden="true"></i></span>
                        <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" placeholder="Minimum 8 characters" autocomplete="new-password" minlength="8" data-capslock-target="reset-capslock-warning" required>
                        <button class="btn btn-outline-secondary" type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false" title="Show password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div id="reset-capslock-warning" class="form-text text-warning-emphasis fw-semibold" hidden role="status">
                        <i class="bi bi-capslock-fill me-1" aria-hidden="true"></i> Caps Lock is on.
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="password_confirmation">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-muted" aria-hidden="true"></i></span>
                        <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" placeholder="Re-enter password" autocomplete="new-password" minlength="8" required>
                        <button class="btn btn-outline-secondary" type="button" data-password-toggle="password_confirmation" aria-label="Show confirm password" aria-pressed="false" title="Show confirm password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button class="btn btn-jq w-100 py-2" type="submit">
                    <i class="bi bi-shield-check me-1" aria-hidden="true"></i> Reset Password
                </button>
            </form>
        </div>
    </div>
</div>

@endsection
