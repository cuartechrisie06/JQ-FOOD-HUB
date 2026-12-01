@extends('layouts.public')
@section('title', 'Verify Your Email - JQ Food Hub')
@section('content')

<div class="row justify-content-center py-4">
    <div class="col-md-7 col-lg-5">
        <div class="card p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="stat-icon bg-warning-subtle text-warning-emphasis mx-auto mb-3" style="width: 64px; height: 64px;">
                    <i class="bi bi-envelope-check-fill fs-2" aria-hidden="true"></i>
                </div>
                <h1 class="h3 fw-bold text-dark mb-1">Verify Your Email</h1>
                <p class="text-muted small mb-0">
                    Enter the 6-digit code we sent to<br>
                    <strong class="text-dark">{{ $email }}</strong>
                </p>
            </div>

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show small mb-4" role="alert">
                    @foreach($errors->all() as $error)
                        <div><i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i> {{ $error }}</div>
                    @endforeach
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <form method="POST" action="{{ route('register.verify') }}" class="mb-3" data-once>
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="otp">6-Digit Verification Code</label>
                    <input id="otp"
                           type="text"
                           name="otp"
                           inputmode="numeric"
                           pattern="[0-9]{6}"
                           autocomplete="one-time-code"
                           maxlength="6"
                           class="form-control form-control-lg text-center fw-extrabold @error('otp') is-invalid @enderror"
                           style="letter-spacing: 0.45em; font-size: 1.5rem;"
                           placeholder="000000"
                           value="{{ old('otp') }}"
                           autofocus
                           required>
                    <div class="form-text text-center">
                        Code expires in 10 minutes. Check your Spam or Junk folder if you don't see it.
                    </div>
                </div>

                <button class="btn btn-jq btn-lg w-100 py-2" type="submit">
                    <i class="bi bi-shield-check me-1" aria-hidden="true"></i> Verify &amp; Create Account
                </button>
            </form>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top small">
                <form method="POST" action="{{ route('register.resend-otp') }}" data-once>
                    @csrf
                    <button class="btn btn-link btn-sm p-0 fw-semibold text-danger text-decoration-none"
                            type="submit"
                            id="resend-otp-btn"
                            @if($resendWaitSeconds > 0) disabled data-cooldown="{{ $resendWaitSeconds }}" @endif>
                        @if($resendWaitSeconds > 0)
                            Resend code in <span id="resend-countdown">{{ $resendWaitSeconds }}</span>s
                        @else
                            <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i> Resend code
                        @endif
                    </button>
                </form>

                <a class="text-muted text-decoration-none" href="{{ route('register') }}">
                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Change email
                </a>
            </div>
        </div>
    </div>
</div>

@if($resendWaitSeconds > 0)
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('resend-otp-btn');
    const span = document.getElementById('resend-countdown');
    if (!btn || !span) return;
    let remaining = parseInt(btn.dataset.cooldown, 10) || 0;
    const timer = setInterval(function () {
        remaining -= 1;
        if (remaining <= 0) {
            clearInterval(timer);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i> Resend code';
        } else {
            span.textContent = String(remaining);
        }
    }, 1000);
});
</script>
@endif

@endsection
