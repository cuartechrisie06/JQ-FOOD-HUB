@extends('layouts.admin')
@section('title', 'Catering Bookings - Admin')
@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Catering Bookings</h1>
        <p class="text-muted small mb-0">Review event requests, check calendar slots, and open confirmed catering orders.</p>
    </div>
    <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.availability.index') }}">
        <i class="bi bi-calendar-week me-1" aria-hidden="true"></i> Order Calendar
    </a>
</div>

<div class="card mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('admin.catering-bookings.index') }}" class="row g-3 align-items-end" data-autosubmit role="search">
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="booking-status">Status</label>
                <select class="form-select" id="booking-status" name="status">
                    <option value="">All statuses</option>
                    @foreach(['Pending', 'Confirmed', 'Rejected', 'Cancelled'] as $status)
                        <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="booking-date">Event date</label>
                <input class="form-control" type="date" id="booking-date" name="date" value="{{ request('date') }}">
            </div>
            <div class="col-lg-4">
                <label class="form-label" for="booking-search">Search customer, event, or package</label>
                <input class="form-control" type="search" id="booking-search" name="search" value="{{ request('search') }}" placeholder="Customer name, birthday, package...">
            </div>
            <div class="col-lg-2 d-grid">
                <button class="btn btn-jq" type="submit"><i class="bi bi-funnel-fill me-1" aria-hidden="true"></i> Filter</button>
            </div>
            @if(request()->hasAny(['status', 'date', 'search']))
                <div class="col-12 d-flex justify-content-between align-items-center pt-2 border-top small">
                    <span class="text-muted">{{ $bookings->total() }} {{ \Illuminate\Support\Str::plural('booking', $bookings->total()) }} found</span>
                    <a href="{{ route('admin.catering-bookings.index') }}" class="text-danger text-decoration-none fw-semibold">Clear filters</a>
                </div>
            @endif
        </form>
    </div>
</div>

<div class="card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Event Date &amp; Type</th>
                    <th>Package</th>
                    <th>Estimate</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($bookings as $booking)
                <tr>
                    <td>
                        <div class="fw-semibold text-dark">{{ $booking->user->full_name }}</div>
                        <div class="small text-muted">{{ $booking->user->phone }}</div>
                    </td>
                    <td>
                        <div class="fw-semibold text-dark text-nowrap">{{ $booking->calendar->slot_date->format('M j, Y') }} &middot; {{ substr($booking->event_time, 0, 5) }}</div>
                        <div class="small text-muted">{{ $booking->event_type }} &middot; {{ $booking->guest_count }} pax</div>
                    </td>
                    <td>
                        <div class="fw-semibold text-dark">{{ $booking->foodPackage->package_name }}</div>
                        @if($booking->drink_option)<div class="small text-muted">{{ $booking->drink_option }}</div>@endif
                    </td>
                    <td class="text-nowrap">
                        <div class="fw-bold text-danger">₱{{ number_format($booking->computeTotal(), 2) }}</div>
                        <div class="small text-muted">DP: ₱{{ number_format($booking->computeDownpayment(), 2) }}</div>
                    </td>
                    <td>
                        @include('partials.status-badge', ['status' => $booking->status])
                        @if($booking->order)
                            <div class="mt-1">
                                <a class="small fw-semibold text-decoration-none" href="{{ route('admin.orders.show', $booking->order) }}">
                                    Order JQ-{{ str_pad((string) $booking->order_id, 4, '0', STR_PAD_LEFT) }} &rarr;
                                </a>
                            </div>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.catering-bookings.show', $booking) }}">Details</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-5">No catering requests match your filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-4 d-flex justify-content-center">{{ $bookings->links() }}</div>
@endsection
