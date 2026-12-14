@extends('layouts.public')
@section('title', 'Order Details - JQ Food Hub')
@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('orders.index') }}" class="text-decoration-none text-muted">My Orders</a></li>
        <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">JQ-{{ str_pad($order->order_id, 4, '0', STR_PAD_LEFT) }}</li>
    </ol>
</nav>

@php
    $orderPaymentBadge = null;
    if ($order->status !== 'Cancelled' && $order->payments->isNotEmpty()) {
        if ($order->payments->contains('status', 'Rejected')) {
            $orderPaymentBadge = 'Payment Rejected';
        } elseif ($order->payments->contains(fn ($p) => $p->status === 'Pending' && ! empty($p->proof_image))) {
            $orderPaymentBadge = 'Payment Under Review';
        } elseif ($order->payments->contains('status', 'Pending')) {
            $orderPaymentBadge = 'Payment Pending';
        } elseif ($order->payments->every(fn ($p) => $p->status === 'Verified')) {
            $orderPaymentBadge = 'Payment Verified';
        }
    }
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h2 mb-0 fw-bold">Order JQ-{{ str_pad($order->order_id, 4, '0', STR_PAD_LEFT) }}</h1>
    <div class="d-flex flex-wrap align-items-center gap-2">
        @if($orderPaymentBadge)
            @include('partials.status-badge', ['status' => $orderPaymentBadge])
        @endif
        @include('partials.status-badge', ['status' => $order->status])
        @if(! empty($canCancel))
            <form method="POST" action="{{ route('orders.cancel', $order) }}" data-confirm="Cancel order JQ-{{ str_pad($order->order_id, 4, '0', STR_PAD_LEFT) }}? This cannot be undone." data-confirm-label="Yes, cancel order" data-once>
                @csrf @method('PATCH')
                <button class="btn btn-sm btn-outline-danger" type="submit">
                    <i class="bi bi-x-circle me-1" aria-hidden="true"></i> Cancel Order
                </button>
            </form>
        @endif
    </div>
</div>

<div class="card mb-4"><div class="card-body">
    <div class="row g-3">
        <div class="col-md-6"><div class="small text-muted">Type</div><strong>{{ $order->order_type }}</strong></div>
        <div class="col-md-6"><div class="small text-muted">Fulfillment</div><strong>{{ $order->fulfillment_method }}</strong></div>
        <div class="col-md-6"><div class="small text-muted">Date</div><strong>{{ $order->calendar->slot_date->format('M j, Y') }}</strong></div>
        <div class="col-md-6"><div class="small text-muted">Time</div><strong>{{ \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') }}</strong></div>
        @if($order->delivery_address)<div class="col-12"><div class="small text-muted">Delivery address / Event venue</div><strong>{{ $order->delivery_address }}</strong></div>@endif
        @if($order->booking)
            <div class="col-md-4"><div class="small text-muted">Event Type</div><strong>{{ $order->booking->event_type }}</strong></div>
            <div class="col-md-4"><div class="small text-muted">Guest Count</div><strong>{{ $order->booking->guest_count }} pax</strong></div>
            @if($order->booking->drink_option)
                <div class="col-md-4"><div class="small text-muted">Drink Option</div><strong>{{ $order->booking->drink_option }}</strong></div>
            @endif
        @endif
        @if($order->notes)<div class="col-12"><div class="small text-muted">Special instructions</div><div>{{ $order->notes }}</div></div>@endif
    </div>
</div></div>

@if($order->status === 'Completed')
    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <i class="bi bi-star-fill text-warning me-1" aria-hidden="true"></i>
            <strong>How was your order?</strong>
            <span class="small text-muted ms-1">{{ $order->review ? 'You have already submitted a review for this order.' : 'Share your feedback to help other customers.' }}</span>
        </div>
        <a class="btn btn-sm btn-jq" href="{{ route('reviews.mine') }}">
            {{ $order->review ? 'View My Review' : 'Leave a Review' }}
        </a>
    </div>
@endif

<div class="card mb-4"><div class="table-responsive"><table class="table mb-0 align-middle">
    <thead><tr><th>Item</th><th>Qty</th><th class="text-end">Unit Price</th><th class="text-end">Subtotal</th></tr></thead>
    <tbody>@foreach($order->items as $item)<tr><td>{{ $item->product->product_name ?? $item->foodPackage->package_name ?? 'Item unavailable' }}@if($item->selected_options) <span class="badge bg-light text-dark border ms-1">{{ $item->selected_options }}</span>@endif</td><td>{{ $item->quantity }}</td><td class="text-end">₱{{ number_format($item->unit_price, 2) }}</td><td class="text-end">₱{{ number_format($item->subtotal, 2) }}</td></tr>@endforeach</tbody>
    <tfoot>
        <tr><th colspan="3" class="text-end">Total</th><th class="text-end text-danger">₱{{ number_format($order->total_amount, 2) }}</th></tr>
        @if((float) $order->downpayment_amount > 0)
            <tr><th colspan="3" class="text-end">Down Payment</th><th class="text-end">₱{{ number_format($order->downpayment_amount, 2) }}</th></tr>
        @endif
    </tfoot>
</table></div></div>

@include('orders._payment', ['order' => $order])

<div class="card mb-4"><div class="card-body">
    <h2 class="h5 fw-bold mb-3">Status Timeline</h2>
    <ol class="timeline">
        @foreach($timeline as $entry)
            <li>
                <strong>{{ $entry['status'] }}</strong> &mdash; {{ $entry['message'] }}
                <div class="small text-muted">{{ $entry['created_at']?->format('M j, Y g:i A') }}</div>
            </li>
        @endforeach
    </ol>
</div></div>
<a class="btn btn-outline-dark" href="{{ route('orders.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to My Orders</a>
@endsection
