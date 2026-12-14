@extends('layouts.public')
@section('title', 'My Orders - JQ Food Hub')
@section('content')

<div class="mb-4">
    <h1 class="h2 fw-bold text-dark mb-1">My Orders</h1>
    <p class="text-muted">Track your food orders and catering reservations.</p>
</div>

@if(! empty($alerts) && $alerts->isNotEmpty())
    <div class="mb-4 d-grid gap-2">
        @foreach($alerts as $alert)
            @php
                $alertStyle = match ($alert->type) {
                    'Payment Rejected', 'Booking Rejected' => 'alert-danger',
                    'Payment Verified' => 'alert-success',
                    'Balance Reminder' => 'alert-warning',
                    default => 'alert-info',
                };
            @endphp
            <div class="alert {{ $alertStyle }} alert-dismissible fade show d-flex flex-wrap justify-content-between align-items-center gap-2 mb-0" role="alert">
                <div>
                    <strong class="me-1">{{ $alert->type }}:</strong> {{ $alert->message }}
                </div>
                <div class="d-flex align-items-center gap-2">
                    @if($alert->order_id)
                        <a class="btn btn-sm btn-outline-dark" href="{{ route('orders.show', $alert->order_id) }}">View Order</a>
                    @endif
                    <button type="button" class="btn-close position-static" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            </div>
        @endforeach
    </div>
@endif

@if($bookings->isNotEmpty())
    <h2 class="h5 fw-bold mb-3">Catering requests</h2>
    <div class="card overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="bg-light"><tr><th>Event date</th><th>Package &amp; Venue</th><th>Estimate</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                <tbody>
                    @foreach($bookings as $booking)
                        @php
                            $estTotal = $booking->computeTotal();
                            $estDown = $booking->computeDownpayment();
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold text-dark">{{ $booking->calendar->slot_date->format('M j, Y') }}</div>
                                <div class="small text-muted">{{ $booking->event_type }} &middot; {{ \Illuminate\Support\Carbon::parse($booking->event_time)->format('g:i A') }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $booking->foodPackage->package_name }}</div>
                                <div class="small text-muted">
                                    {{ $booking->guest_count }} pax @if($booking->drink_option)&middot; {{ $booking->drink_option }}@endif
                                </div>
                                <div class="small text-muted"><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $booking->event_location }}</div>
                            </td>
                            <td class="text-nowrap">
                                <div class="fw-bold text-dark">₱{{ number_format($estTotal, 2) }}</div>
                                <div class="small text-muted">50% DP: ₱{{ number_format($estDown, 2) }}</div>
                            </td>
                            <td>
                                @include('partials.status-badge', ['status' => $booking->status === 'Pending' ? 'Pending review' : $booking->status])
                                @if($booking->status === 'Rejected' && $booking->rejection_reason)
                                    <div class="small text-danger mt-1">Reason: {{ $booking->rejection_reason }}</div>
                                @endif
                            </td>
                            <td class="text-end">
                                @if($booking->status === 'Pending')
                                    <form method="POST" action="{{ route('catering.bookings.cancel', $booking) }}" data-confirm="Cancel this pending catering request? Your selected date will be released." data-confirm-label="Yes, cancel request">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-x-circle" aria-hidden="true"></i> Cancel</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <h2 class="h5 fw-bold mb-3">Orders</h2>
@endif

@if($orders->isEmpty())
    <div class="card p-5 text-center my-4">
        <div class="display-5 text-muted mb-3"><i class="bi bi-receipt" aria-hidden="true"></i></div>
        <h2 class="h4 fw-bold text-dark mb-2">No orders placed yet</h2>
        <p class="text-muted col-md-5 mx-auto mb-4">You haven't placed any orders with us yet. Check out our delicious lumpia and catering packages!</p>
        <div>
            <a class="btn btn-jq px-4" href="{{ route('products.index') }}">
                <i class="bi bi-bag-plus" aria-hidden="true"></i> Order Now
            </a>
        </div>
    </div>
@else
    <div class="card overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>Order Reference</th>
                        <th>Fulfillment Date</th>
                        <th>Method</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td>
                                <div class="fw-bold text-dark">
                                    <i class="bi bi-receipt me-1 text-danger" aria-hidden="true"></i> JQ-{{ str_pad($order->order_id, 4, '0', STR_PAD_LEFT) }}
                                </div>
                                <div class="small text-muted">{{ $order->order_type }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $order->calendar->slot_date->format('M j, Y') }}</div>
                                <div class="small text-muted">{{ $order->fulfillment_time ? \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') : '' }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-2 py-1">
                                    <i class="bi {{ $order->fulfillment_method === 'Delivery' ? 'bi-truck' : 'bi-shop' }} me-1" aria-hidden="true"></i>
                                    {{ $order->fulfillment_method }}
                                </span>
                            </td>
                            <td class="fw-bold text-danger text-nowrap">
                                @php
                                    $rowVerifiedPaid = (float) $order->payments->where('status', 'Verified')->sum('amount');
                                    $rowRemaining = max(0.0, round((float) $order->total_amount - $rowVerifiedPaid, 2));
                                @endphp
                                <div>₱{{ number_format($order->total_amount, 2) }}</div>
                                @if(! in_array($order->status, ['Cancelled', 'Completed'], true) && $rowVerifiedPaid > 0 && $rowRemaining > 0)
                                    <div class="small fw-semibold text-warning-emphasis mt-1">
                                        <i class="bi bi-bell-fill me-1" aria-hidden="true"></i>Balance due: ₱{{ number_format($rowRemaining, 2) }}
                                    </div>
                                @endif
                            </td>
                            <td>
                                @php
                                    $paymentBadge = null;
                                    if ($order->status !== 'Cancelled' && $order->payments->isNotEmpty()) {
                                        if ($order->payments->contains('status', 'Rejected')) {
                                            $paymentBadge = 'Payment Rejected';
                                        } elseif ($order->payments->contains(fn ($p) => $p->status === 'Pending' && ! empty($p->proof_image))) {
                                            $paymentBadge = 'Payment Under Review';
                                        } elseif ($order->payments->contains('status', 'Pending')) {
                                            $paymentBadge = 'Payment Pending';
                                        }
                                    }
                                @endphp
                                <div class="d-flex flex-wrap gap-1">
                                    @include('partials.status-badge', ['status' => $paymentBadge ?? $order->status])
                                    @if($paymentBadge && $order->status !== 'Pending')
                                        @include('partials.status-badge', ['status' => $order->status])
                                    @endif
                                </div>
                            </td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-dark" href="{{ route('orders.show', $order) }}">
                                    Details <i class="bi bi-chevron-right ms-1" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-center">
        {{ $orders->links() }}
    </div>
@endif

@endsection
