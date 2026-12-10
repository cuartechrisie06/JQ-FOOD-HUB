@extends('layouts.admin')
@section('title', 'Catering Booking #'.$booking->booking_id.' - Admin')
@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb" class="mb-1">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('admin.orders.index') }}" class="text-decoration-none text-muted">Orders</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.orders.index', ['tab' => 'catering']) }}" class="text-decoration-none text-muted">Catering Requests</a></li>
                <li class="breadcrumb-item active fw-semibold" aria-current="page">Booking #{{ $booking->booking_id }}</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h1 class="h3 fw-bold text-dark mb-0">Booking #{{ $booking->booking_id }}</h1>
            @include('partials.status-badge', ['status' => $booking->status])
        </div>
    </div>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.orders.index', ['tab' => 'catering']) }}">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to Catering Requests
    </a>
</div>

<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-calendar2-heart text-danger me-1" aria-hidden="true"></i> Event &amp; Customer Details</h2>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <div class="small text-muted">Customer</div>
                <div class="fw-bold text-dark">{{ $booking->user->full_name }}</div>
                <div class="small text-muted">{{ $booking->user->email }} &middot; {{ $booking->user->phone }}</div>
            </div>
            <div class="col-md-6">
                <div class="small text-muted">Event Schedule</div>
                <div class="fw-bold text-dark">{{ $booking->calendar->slot_date->format('D, M j, Y') }} &middot; {{ \Illuminate\Support\Carbon::parse($booking->event_time)->format('g:i A') }}</div>
                <div class="small text-muted">{{ $booking->event_type }} &middot; {{ $booking->guest_count }} pax</div>
            </div>
            <div class="col-md-6">
                <div class="small text-muted">Package</div>
                <div class="fw-semibold text-dark">
                    {{ $booking->foodPackage->package_name }}
                    <span class="badge bg-secondary ms-1">{{ $booking->foodPackage->pricing_type }}</span>
                </div>
                <div class="small text-muted">Drink Option: {{ $booking->drink_option ?: ($booking->foodPackage->pricing_type === 'Per Pax' ? 'Solo' : 'N/A') }}</div>
                @if($booking->foodPackage->freebie)
                    <div class="small text-success mt-1"><i class="bi bi-gift me-1" aria-hidden="true"></i> {{ $booking->foodPackage->freebie }}</div>
                @endif
            </div>
            <div class="col-md-6">
                <div class="small text-muted">Estimated Pricing</div>
                <div class="fw-bold text-danger">
                    ₱{{ number_format($booking->computeTotal(), 2) }}
                    @if($booking->foodPackage->pricing_type === 'Per Pax')
                        <span class="small fw-normal text-muted">({{ $booking->guest_count }} &times; ₱{{ number_format($booking->foodPackage->computePricePerPax($booking->drink_option), 2) }})</span>
                    @endif
                </div>
                <div class="small text-muted">50% Down Payment: <strong>₱{{ number_format($booking->computeDownpayment(), 2) }}</strong></div>
            </div>
            <div class="col-12">
                <div class="small text-muted">Event Venue / Location</div>
                <div class="fw-semibold text-dark">{{ $booking->event_location }}</div>
            </div>
            <div class="col-12">
                <div class="small text-muted">Special Requests</div>
                <div class="p-2 rounded bg-light border small">{{ $booking->special_requests ?: 'None' }}</div>
            </div>
            @if($booking->rejection_reason)
                <div class="col-12">
                    <div class="alert alert-danger py-2 mb-0 small"><strong>Rejection Reason:</strong> {{ $booking->rejection_reason }}</div>
                </div>
            @endif
            @if($booking->order)
                <div class="col-12">
                    <div class="small text-muted">Linked Order</div>
                    <a class="fw-bold text-danger text-decoration-none" href="{{ route('admin.orders.show', $booking->order) }}">
                        Order JQ-{{ str_pad((string) $booking->order_id, 4, '0', STR_PAD_LEFT) }} &rarr;
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

@if($booking->status === 'Pending' && ! $booking->order_id)
    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap gap-3 align-items-end justify-content-between">
            <form method="POST" action="{{ route('admin.catering-bookings.confirm', $booking) }}" data-confirm="Confirm this request and create its order?" data-confirm-label="Yes, confirm" data-once>
                @csrf @method('PATCH')
                <button class="btn btn-jq" type="submit"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Confirm &amp; Create Order</button>
            </form>
            <form class="d-flex flex-wrap gap-2 align-items-end flex-grow-1 justify-content-md-end" method="POST" action="{{ route('admin.catering-bookings.reject', $booking) }}" data-confirm="Reject this catering request? The customer will be notified." data-confirm-label="Yes, reject" data-once>
                @csrf @method('PATCH')
                <div style="min-width: 240px;">
                    <label class="form-label small mb-1" for="booking_rejection_reason">Rejection reason <span class="text-muted fw-normal">(optional)</span></label>
                    <input type="text" id="booking_rejection_reason" name="rejection_reason" class="form-control form-control-sm" maxlength="500" placeholder="Reason shown to customer...">
                </div>
                <button class="btn btn-sm btn-outline-danger" type="submit">Reject</button>
            </form>
        </div>
    </div>
@endif

@endsection
