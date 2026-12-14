@extends('layouts.admin')
@section('title', ($tab === 'catering' ? 'Catering Requests' : 'Manage Orders').' - Admin')
@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Manage Orders</h1>
        <p class="text-muted small mb-0">Track customer orders, verify payments, and review incoming catering requests in one place.</p>
    </div>
    <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.availability.index') }}">
        <i class="bi bi-calendar-week me-1" aria-hidden="true"></i> Order Calendar
    </a>
</div>

<nav class="menu-tabs mb-4" aria-label="Order views">
    <ul class="menu-tabs-list menu-tabs-stack-sm list-unstyled" role="list">
        <li>
            <a class="menu-tab {{ $tab === 'orders' ? 'active' : '' }}" href="{{ route('admin.orders.index') }}" @if($tab === 'orders') aria-current="page" @endif>
                <i class="bi bi-receipt" aria-hidden="true"></i>
                <span>Orders</span>
                <span class="menu-tab-count">{{ $totalOrdersCount }}</span>
            </a>
        </li>
        <li>
            <a class="menu-tab {{ $tab === 'catering' ? 'active' : '' }}" href="{{ route('admin.orders.index', ['tab' => 'catering']) }}" @if($tab === 'catering') aria-current="page" @endif>
                <i class="bi bi-calendar2-heart" aria-hidden="true"></i>
                <span>Catering Requests</span>
                @if($pendingBookingsCount > 0)
                    <span class="badge bg-warning text-dark rounded-pill px-2">{{ $pendingBookingsCount }} pending</span>
                @else
                    <span class="menu-tab-count">{{ $totalBookingsCount }}</span>
                @endif
            </a>
        </li>
    </ul>
</nav>

@if($tab === 'catering')
    <div class="card mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="{{ route('admin.orders.index') }}" class="row g-3 align-items-end" data-autosubmit role="search">
                <input type="hidden" name="tab" value="catering">
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="booking-status">Request status</label>
                    <select class="form-select" id="booking-status" name="booking_status">
                        <option value="">All statuses</option>
                        @foreach(['Pending', 'Confirmed', 'Rejected', 'Cancelled'] as $status)
                            <option value="{{ $status }}" @selected(request('booking_status') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="booking-date">Event date</label>
                    <input class="form-control" type="date" id="booking-date" name="date" value="{{ request('date') }}">
                </div>
                <div class="col-lg-4">
                    <label class="form-label" for="booking-search">Search requests</label>
                    <input class="form-control" type="search" id="booking-search" name="search" value="{{ request('search') }}" placeholder="Customer, event, or package...">
                </div>
                <div class="col-lg-2 d-grid">
                    <button class="btn btn-jq" type="submit"><i class="bi bi-funnel-fill me-1" aria-hidden="true"></i> Filter</button>
                </div>
                @if(request()->hasAny(['booking_status', 'date', 'search']))
                    <div class="col-12 d-flex justify-content-between align-items-center pt-2 border-top small">
                        <span class="text-muted" role="status">{{ $bookings->total() }} {{ \Illuminate\Support\Str::plural('request', $bookings->total()) }} found</span>
                        <a href="{{ route('admin.orders.index', ['tab' => 'catering']) }}" class="text-danger text-decoration-none fw-semibold">
                            <i class="bi bi-x-circle" aria-hidden="true"></i> Clear filters
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <div class="card overflow-hidden mb-3">
        <div class="d-md-none">
            @forelse($bookings as $booking)
                <div class="mobile-admin-card">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-bold text-dark">{{ $booking->foodPackage->package_name }}</div>
                            <div class="small text-muted">{{ $booking->user->full_name }} &middot; {{ $booking->user->phone }}</div>
                        </div>
                        @include('partials.status-badge', ['status' => $booking->status])
                    </div>
                    <div class="small text-dark mb-1">
                        <i class="bi bi-calendar-event text-danger me-1" aria-hidden="true"></i>
                        <strong>{{ $booking->calendar->slot_date->format('M j, Y') }}</strong> &middot; {{ \Illuminate\Support\Carbon::parse($booking->event_time)->format('g:i A') }}
                    </div>
                    <div class="small text-muted mb-2">
                        {{ $booking->event_type }} &middot; {{ $booking->guest_count }} pax &middot; {{ $booking->event_location }}
                        @if($booking->drink_option) &middot; {{ $booking->drink_option }}@endif
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light rounded-3 px-3 py-2 mb-3 small">
                        <span class="text-muted">Estimate / 50% DP</span>
                        <span class="fw-bold text-danger text-nowrap">₱{{ number_format($booking->computeTotal(), 2) }} <span class="text-muted fw-normal">(DP ₱{{ number_format($booking->computeDownpayment(), 2) }})</span></span>
                    </div>
                    @if($booking->order)
                        <div class="mb-2">
                            <a class="small fw-semibold text-decoration-none" href="{{ route('admin.orders.show', $booking->order) }}">
                                Order JQ-{{ str_pad((string) $booking->order_id, 4, '0', STR_PAD_LEFT) }} &rarr;
                            </a>
                        </div>
                    @endif
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-outline-dark flex-grow-1" href="{{ route('admin.catering-bookings.show', $booking) }}">Details</a>
                        @if($booking->status === 'Pending' && ! $booking->order_id)
                            <form class="flex-grow-1" method="POST" action="{{ route('admin.catering-bookings.confirm', $booking) }}" data-confirm="Approve this catering request and create its order?" data-confirm-label="Yes, approve" data-once>
                                @csrf @method('PATCH')
                                <button class="btn btn-sm btn-jq w-100" type="submit">Approve</button>
                            </form>
                            <button class="btn btn-sm btn-outline-danger flex-grow-1"
                                    type="button"
                                    data-bs-toggle="modal"
                                    data-bs-target="#rejectBookingModal"
                                    data-reject-booking-action="{{ route('admin.catering-bookings.reject', $booking) }}"
                                    data-reject-booking-label="{{ $booking->foodPackage?->package_name ?? 'this catering request' }} ({{ $booking->user?->full_name ?? 'Customer' }})">
                                Reject
                            </button>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-5 px-3">
                    <i class="bi bi-calendar2-x fs-2 text-muted d-block mb-2" aria-hidden="true"></i>
                    No catering requests match your filters.
                </div>
            @endforelse
        </div>
        <div class="table-responsive d-none d-md-block">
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
                            <div class="fw-semibold text-dark text-nowrap">{{ $booking->calendar->slot_date->format('M j, Y') }} &middot; {{ \Illuminate\Support\Carbon::parse($booking->event_time)->format('g:i A') }}</div>
                            <div class="small text-muted">{{ $booking->event_type }} &middot; {{ $booking->guest_count }} pax</div>
                            <div class="small text-muted">{{ $booking->event_location }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $booking->foodPackage->package_name }}</div>
                            @if($booking->drink_option)<div class="small text-muted">{{ $booking->drink_option }}</div>@endif
                        </td>
                        <td class="text-nowrap">
                            <div class="fw-bold text-danger">₱{{ number_format($booking->computeTotal(), 2) }}</div>
                            <div class="small text-muted">50% DP: ₱{{ number_format($booking->computeDownpayment(), 2) }}</div>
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
                            <div class="d-inline-flex gap-1">
                                <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.catering-bookings.show', $booking) }}">Details</a>
                                @if($booking->status === 'Pending' && ! $booking->order_id)
                                    <form method="POST" action="{{ route('admin.catering-bookings.confirm', $booking) }}" data-confirm="Approve this catering request and create its order?" data-confirm-label="Yes, approve" data-once>
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-jq" type="submit">Approve</button>
                                    </form>
                                    <button class="btn btn-sm btn-outline-danger"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#rejectBookingModal"
                                            data-reject-booking-action="{{ route('admin.catering-bookings.reject', $booking) }}"
                                            data-reject-booking-label="{{ $booking->foodPackage?->package_name ?? 'this catering request' }} ({{ $booking->user?->full_name ?? 'Customer' }})">
                                        Reject
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-calendar2-x fs-2 text-muted d-block mb-2" aria-hidden="true"></i>
                            No catering requests match your filters.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-center">
        {{ $bookings->links() }}
    </div>

    <div class="modal fade" id="rejectBookingModal" tabindex="-1" aria-labelledby="rejectBookingModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="rejectBookingForm" action="" data-once>
                    @csrf @method('PATCH')
                    <div class="modal-header">
                        <h2 class="modal-title h5 fw-bold" id="rejectBookingModalTitle">Reject Catering Request</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted mb-3">Rejecting <strong id="rejectBookingLabel">this catering request</strong> will release the date and notify the customer by email.</p>
                        <label class="form-label" for="booking_rejection_reason">Reason for rejection <span class="text-muted fw-normal">(optional, sent to customer)</span></label>
                        <textarea class="form-control" id="booking_rejection_reason" name="rejection_reason" rows="3" maxlength="500" placeholder="e.g., Date is already at full kitchen capacity, or please message us to adjust guest count."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Reject Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@else
    @if($pendingBookingsCount > 0)
        <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4" role="status">
            <div>
                <i class="bi bi-calendar2-heart-fill me-1" aria-hidden="true"></i>
                <strong>Catering requests awaiting review ({{ $pendingBookingsCount }})</strong>
                <span class="small ms-1">Approve or reject incoming catering inquiries before they become orders.</span>
            </div>
            <a class="btn btn-sm btn-jq-dark" href="{{ route('admin.orders.index', ['tab' => 'catering', 'booking_status' => 'Pending']) }}">
                Review Requests &rarr;
            </a>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="{{ route('admin.orders.index') }}" data-autosubmit role="search">
                <div class="row g-3 align-items-end">
                    <div class="col-sm-6 col-md-4 col-xxl-2">
                        <label class="form-label" for="filter-date">Fulfillment date</label>
                        <input class="form-control" type="date" id="filter-date" name="date" value="{{ request('date') }}">
                    </div>
                    <div class="col-sm-6 col-md-4 col-xxl-2">
                        <label class="form-label" for="filter-type">Order type</label>
                        <select class="form-select" id="filter-type" name="type">
                            <option value="">All types</option>
                            @foreach(['Regular', 'Bulk', 'Packed Lunch', 'Catering'] as $orderType)
                                <option value="{{ $orderType }}" @selected(request('type') === $orderType)>{{ $orderType }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-md-4 col-xxl-2">
                        <label class="form-label" for="filter-status">Order status</label>
                        <select class="form-select" id="filter-status" name="status">
                            <option value="">All statuses</option>
                            @foreach(['Pending', 'Confirmed', 'Preparing', 'Ready', 'Out for Delivery', 'Completed', 'Cancelled'] as $status)
                                <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-md-4 col-xxl-2">
                        <label class="form-label" for="filter-payment">Payment</label>
                        <select class="form-select" id="filter-payment" name="payment">
                            <option value="">Any payment</option>
                            @foreach(['Pending' => 'Pending review', 'Verified' => 'Verified', 'BalanceDue' => 'Unpaid balance', 'Rejected' => 'Rejected'] as $value => $label)
                                <option value="{{ $value }}" @selected(request('payment') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-6 col-md-4 col-xxl-2">
                        <label class="form-label" for="filter-method">Method</label>
                        <select class="form-select" id="filter-method" name="method">
                            <option value="">Pickup &amp; Delivery</option>
                            <option value="Pickup" @selected(request('method') === 'Pickup')>Pickup</option>
                            <option value="Delivery" @selected(request('method') === 'Delivery')>Delivery</option>
                        </select>
                    </div>
                    <div class="col-sm-6 col-md-4 col-xxl-2">
                        <label class="form-label" for="search">Search</label>
                        <div class="input-group">
                            <input class="form-control" type="search" id="search" name="search" value="{{ request('search') }}" placeholder="JQ-0001 or name">
                            <button class="btn btn-jq" type="submit" aria-label="Apply filters"><i class="bi bi-search" aria-hidden="true"></i></button>
                        </div>
                    </div>
                </div>
                @if(request()->hasAny(['date', 'type', 'status', 'search', 'payment', 'method']))
                    <div class="mt-3 pt-2 border-top d-flex align-items-center justify-content-between">
                        <span class="small text-muted" role="status">{{ $orders->total() }} {{ Str::plural('order', $orders->total()) }} found</span>
                        <a href="{{ route('admin.orders.index') }}" class="small text-danger text-decoration-none fw-semibold">
                            <i class="bi bi-x-circle" aria-hidden="true"></i> Clear filters
                        </a>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <div class="card overflow-hidden mb-3">
        <div class="d-md-none">
            @forelse($orders as $order)
                @php
                    $mRef = 'JQ-'.str_pad($order->order_id, 4, '0', STR_PAD_LEFT);
                    $mAllowed = collect($transitions->allowedTransitions($order));
                    $mForward = $mAllowed->reject(fn ($s) => $s === 'Cancelled')->values();
                    $mCanCancel = $mAllowed->contains('Cancelled');
                    [$mPayLabel, $mPayClass] = match (true) {
                        $order->payments->contains('status', 'Pending') => ['Pending review', 'badge-warning'],
                        $order->payments->contains('status', 'Verified') => ['Verified', 'badge-success'],
                        $order->payments->contains('status', 'Rejected') => ['Rejected', 'badge-danger'],
                        default => ['No payment yet', 'badge-secondary'],
                    };
                    $mVerifiedPaid = (float) $order->payments->where('status', 'Verified')->sum('amount');
                    $mBalance = max(0, round((float) $order->total_amount - $mVerifiedPaid, 2));
                @endphp
                <div class="mobile-admin-card">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <a href="{{ route('admin.orders.show', $order) }}" class="fw-bold text-dark text-decoration-none hover-red">
                                <i class="bi bi-receipt text-danger me-1" aria-hidden="true"></i>{{ $mRef }}
                            </a>
                            <span class="badge bg-light text-secondary border small ms-1">{{ $order->order_type }}</span>
                        </div>
                        @include('partials.status-badge', ['status' => $order->status])
                    </div>
                    <div class="fw-semibold small text-dark">{{ $order->user->full_name }}</div>
                    <div class="small text-muted mb-2">
                        {{ $order->calendar->slot_date->format('M j, Y') }}@if($order->fulfillment_time) &middot; {{ \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') }}@endif &middot; {{ $order->fulfillment_method }}
                    </div>
                    @if($order->items->isNotEmpty())
                        <div class="small text-muted mb-2">
                            @foreach($order->items->take(2) as $orderItem)
                                <div class="text-truncate">{{ $orderItem->quantity }}&times; {{ $orderItem->display_name }}</div>
                            @endforeach
                            @if($order->items->count() > 2)
                                <div class="text-secondary">+{{ $order->items->count() - 2 }} more item(s)</div>
                            @endif
                        </div>
                    @endif
                    <div class="d-flex justify-content-between align-items-center bg-light rounded-3 px-3 py-2 mb-2 small">
                        <div>
                            <span class="fw-bold text-danger">₱{{ number_format($order->total_amount, 2) }}</span>
                            @if($mVerifiedPaid > 0 && $mBalance > 0)
                                <span class="text-muted ms-1">(Bal: ₱{{ number_format($mBalance, 2) }})</span>
                            @elseif($mBalance === 0.0 && $mVerifiedPaid > 0)
                                <span class="text-success ms-1">&middot; Paid</span>
                            @endif
                        </div>
                        <span class="badge-status {{ $mPayClass }}">{{ $mPayLabel }}</span>
                    </div>
                    @if($order->status !== 'Cancelled')
                        @foreach($order->payments->where('status', 'Pending') as $pendingPayment)
                            <div class="small mb-2 p-2 border rounded bg-white">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="fw-semibold">{{ $pendingPayment->payment_type }}: ₱{{ number_format($pendingPayment->amount, 2) }}</span>
                                    <span class="text-muted">{{ $pendingPayment->payment_method }}</span>
                                </div>
                                @if($pendingPayment->proof_image)
                                    <button type="button"
                                            class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold mt-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#proofPreviewModal"
                                            data-proof-url="{{ route('payments.proof.show', $pendingPayment) }}"
                                            data-proof-title="Payment Proof &mdash; {{ $mRef }} ({{ $pendingPayment->payment_type }})">
                                        <i class="bi bi-eye" aria-hidden="true"></i> Preview proof
                                    </button>
                                @endif
                                <div class="d-flex gap-2 mt-2">
                                    <form class="flex-grow-1" method="POST" action="{{ route('admin.payments.verify', $pendingPayment) }}" data-once>
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-jq w-100" type="submit" @disabled($pendingPayment->payment_method !== 'Cash' && ! $pendingPayment->proof_image)>Verify</button>
                                    </form>
                                    <button class="btn btn-sm btn-outline-danger flex-grow-1"
                                            type="button"
                                            data-bs-toggle="modal"
                                            data-bs-target="#rejectPaymentModal"
                                            data-reject-action="{{ route('admin.payments.reject', $pendingPayment) }}"
                                            data-reject-label="{{ $mRef }} ({{ $pendingPayment->payment_type }})">
                                        Reject
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    @endif
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-dark">Details</a>
                        @if($mAllowed->isNotEmpty())
                            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="d-flex flex-wrap gap-2 flex-grow-1" data-once>
                                @csrf @method('PATCH')
                                @foreach($mForward as $index => $status)
                                    <button class="btn btn-sm flex-grow-1 {{ $index === 0 ? 'btn-jq' : 'btn-outline-dark' }}" type="submit" name="status" value="{{ $status }}">
                                        {{ $index === 0 ? 'Mark' : '' }} {{ $status }}
                                    </button>
                                @endforeach
                                @if($mCanCancel)
                                    <button class="btn btn-sm btn-outline-danger" type="submit" name="status" value="Cancelled"
                                            data-confirm="Cancel order {{ $mRef }}? If it was already confirmed, its stock is returned."
                                            data-confirm-label="Yes, cancel order">
                                        Cancel
                                    </button>
                                @endif
                            </form>
                        @endif
                    </div>
                    @if($order->status === 'Pending' && $mForward->isEmpty())
                        <div class="small text-muted mt-1" style="font-size: 0.75rem;">Verify payment to confirm</div>
                    @endif
                </div>
            @empty
                <div class="text-center text-muted py-5 px-3">
                    <i class="bi bi-inbox fs-2 text-muted d-block mb-2" aria-hidden="true"></i>
                    No orders found matching the filter.
                </div>
            @endforelse
        </div>
        <div class="table-responsive d-none d-md-block">
            <table class="table table-hover align-middle mb-0 admin-orders-table">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Customer</th>
                        <th>Fulfillment</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th style="min-width: 145px;">Next step</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($orders as $order)
                    @php
                        $ref = 'JQ-'.str_pad($order->order_id, 4, '0', STR_PAD_LEFT);
                        $allowed = collect($transitions->allowedTransitions($order));
                        $forward = $allowed->reject(fn ($s) => $s === 'Cancelled')->values();
                        $canCancel = $allowed->contains('Cancelled');
                        [$payLabel, $payClass] = match (true) {
                            $order->payments->contains('status', 'Pending') => ['Pending review', 'badge-warning'],
                            $order->payments->contains('status', 'Verified') => ['Verified', 'badge-success'],
                            $order->payments->contains('status', 'Rejected') => ['Rejected', 'badge-danger'],
                            default => ['No payment yet', 'badge-secondary'],
                        };
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-bold text-dark text-nowrap">
                                <a href="{{ route('admin.orders.show', $order) }}" class="text-dark text-decoration-none hover-red">
                                    <i class="bi bi-receipt text-danger me-1" aria-hidden="true"></i>{{ $ref }}
                                </a>
                            </div>
                            <span class="badge bg-light text-secondary border small">{{ $order->order_type }}</span>
                            @if($order->items->isNotEmpty())
                                <div class="small text-muted mt-1" style="max-width: 175px;">
                                    @foreach($order->items->take(2) as $orderItem)
                                        <div class="text-truncate">{{ $orderItem->quantity }}&times; {{ $orderItem->display_name }}</div>
                                    @endforeach
                                    @if($order->items->count() > 2)
                                        <div class="text-secondary">+{{ $order->items->count() - 2 }} more item(s)</div>
                                    @endif
                                </div>
                            @endif
                            <div class="mt-1">
                                <a href="{{ route('admin.orders.show', $order) }}" class="small text-decoration-none fw-semibold">Details &rarr;</a>
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark text-truncate" style="max-width: 160px;" title="{{ $order->user->full_name }}">{{ $order->user->full_name }}</div>
                            <div class="small text-muted text-truncate" style="max-width: 160px;" title="{{ $order->user->email }}">{{ $order->user->email }}</div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark text-nowrap">{{ $order->calendar->slot_date->format('M j, Y') }}</div>
                            <div class="small text-muted text-nowrap">
                                <i class="bi {{ $order->fulfillment_method === 'Delivery' ? 'bi-truck' : 'bi-shop' }} me-1" aria-hidden="true"></i>{{ $order->fulfillment_method }}@if($order->fulfillment_time) &middot; {{ \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') }}@endif
                            </div>
                        </td>
                        <td class="fw-bold text-danger text-nowrap">
                            <div>₱{{ number_format($order->total_amount, 2) }}</div>
                            @php
                                $verifiedPaid = (float) $order->payments->where('status', 'Verified')->sum('amount');
                                $balance = max(0, round((float) $order->total_amount - $verifiedPaid, 2));
                            @endphp
                            @if($verifiedPaid > 0 && $balance > 0)
                                <div class="small fw-normal text-muted">Bal: ₱{{ number_format($balance, 2) }}</div>
                            @elseif($balance === 0.0 && $verifiedPaid > 0)
                                <div class="small fw-normal text-success">Paid in full</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge-status {{ $payClass }}">{{ $payLabel }}</span>
                            @if($order->payments->isNotEmpty())
                                @php $latestPayment = $order->payments->last(); @endphp
                                <div class="small text-muted mt-1">{{ $latestPayment->payment_method }}</div>
                                @if($latestPayment->status === 'Verified' && $latestPayment->proof_image)
                                    <button type="button"
                                            class="btn btn-link btn-sm p-0 text-decoration-none small mt-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#proofPreviewModal"
                                            data-proof-url="{{ route('payments.proof.show', $latestPayment) }}"
                                            data-proof-title="Payment Proof &mdash; {{ $ref }} ({{ $latestPayment->payment_type }})">
                                        <i class="bi bi-image" aria-hidden="true"></i> View proof
                                    </button>
                                @elseif($latestPayment->status === 'Rejected' && $latestPayment->rejection_reason)
                                    <div class="small text-danger mt-1">Reason: {{ Str::limit($latestPayment->rejection_reason, 60) }}</div>
                                @endif
                            @endif
                            @if($order->status !== 'Cancelled')
                                @foreach($order->payments->where('status', 'Pending') as $pendingPayment)
                                    <div class="small mt-2 p-2 border rounded bg-light" style="min-width: 165px;">
                                        <div class="fw-semibold">{{ $pendingPayment->payment_type }}: ₱{{ number_format($pendingPayment->amount, 2) }}</div>
                                        <div class="text-muted">{{ $pendingPayment->payment_method }}@if($pendingPayment->reference_no) &middot; Ref {{ $pendingPayment->reference_no }}@endif</div>
                                        @if($pendingPayment->proof_image)
                                            <div class="mt-1 d-flex align-items-center gap-2">
                                                <button type="button"
                                                        class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#proofPreviewModal"
                                                        data-proof-url="{{ route('payments.proof.show', $pendingPayment) }}"
                                                        data-proof-title="Payment Proof &mdash; {{ $ref }} ({{ $pendingPayment->payment_type }})">
                                                    <i class="bi bi-eye" aria-hidden="true"></i> Preview proof
                                                </button>
                                                <a class="small text-muted" href="{{ route('payments.proof.show', $pendingPayment) }}" target="_blank" rel="noopener" title="Open in new tab" aria-label="Open payment proof in new tab">
                                                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                                </a>
                                            </div>
                                        @elseif($pendingPayment->payment_method !== 'Cash')
                                            <div class="text-muted fst-italic">No proof uploaded yet</div>
                                        @endif
                                        <div class="d-flex gap-1 mt-2">
                                            <form method="POST" action="{{ route('admin.payments.verify', $pendingPayment) }}" data-once>
                                                @csrf @method('PATCH')
                                                <button class="btn btn-sm btn-jq" type="submit" @disabled($pendingPayment->payment_method !== 'Cash' && ! $pendingPayment->proof_image)>Verify</button>
                                            </form>
                                            <button class="btn btn-sm btn-outline-danger"
                                                    type="button"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#rejectPaymentModal"
                                                    data-reject-action="{{ route('admin.payments.reject', $pendingPayment) }}"
                                                    data-reject-label="{{ $ref }} ({{ $pendingPayment->payment_type }})">
                                                Reject
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </td>
                        <td>@include('partials.status-badge', ['status' => $order->status])</td>
                        <td>
                            @if($allowed->isNotEmpty())
                                <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="d-flex flex-wrap gap-1" data-once>
                                    @csrf @method('PATCH')
                                    @foreach($forward as $index => $status)
                                        <button class="btn btn-sm {{ $index === 0 ? 'btn-jq' : 'btn-outline-dark' }}" type="submit" name="status" value="{{ $status }}">
                                            {{ $index === 0 ? 'Mark' : '' }} {{ $status }}
                                        </button>
                                    @endforeach
                                    @if($canCancel)
                                        <button class="btn btn-sm btn-outline-danger" type="submit" name="status" value="Cancelled"
                                                data-confirm="Cancel order {{ $ref }}? If it was already confirmed, its stock is returned."
                                                data-confirm-label="Yes, cancel order">
                                            Cancel
                                        </button>
                                    @endif
                                </form>
                                @if($order->status === 'Pending' && $forward->isEmpty())
                                    <div class="small text-muted mt-1" style="font-size: 0.72rem;">Verify payment to confirm</div>
                                @endif
                            @else
                                <span class="text-muted small fst-italic">Finalized</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-5">
                            <i class="bi bi-inbox fs-2 text-muted d-block mb-2" aria-hidden="true"></i>
                            No orders found matching the filter.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-center">
        {{ $orders->links() }}
    </div>

    @include('admin.orders._payment-modals')
@endif

@endsection
