@extends('layouts.public')
@section('title', 'Forgot Password - JQ Food Hub')
@section('content')

<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5 col-xl-4">
        <div class="card p-4 p-md-5">
            <div class="text-center mb-4">
                <img src="{{ asset('images/logo.png') }}" alt="JQ Food Hub Logo" class="logo-badge logo-badge-lg shadow-sm mx-auto mb-3" width="72" height="72">
                <h1 class="h4 fw-bold text-dark mb-1">Forgot Password</h1>
                <p class="text-muted small mb-0">Enter your email address and we'll send you a reset link.</p>
            </div>

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show small mb-4" role="alert">
                    @foreach($errors->all() as $error)
                        <div><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i> {{ $error }}</div>
                    @endforeach
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" data-once>
                @csrf
                <div class="mb-4">
                    <label class="form-label" for="email">Email Address</label>
                    <div class="input-group has-validation">
                        <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted" aria-hidden="true"></i></span>
                        <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" placeholder="name@example.com" autocomplete="email" required autofocus>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <button class="btn btn-jq w-100 py-2 mb-3" type="submit">
                    <i class="bi bi-envelope-paper me-1" aria-hidden="true"></i> Send Reset Link
                </button>

                <div class="text-center pt-2 border-top">
                    <a class="small fw-bold text-danger text-decoration-none" href="{{ route('login') }}">
                        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to Sign In
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection
