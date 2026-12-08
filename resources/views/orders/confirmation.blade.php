@extends('layouts.public')
@php
    $latestPayment = $order->payments->sortByDesc('payment_id')->first();
    $hasRejectedPayment = $order->payments->contains('status', 'Rejected');
    $hasPendingPayment = $order->payments->contains('status', 'Pending');
    $hasPendingWithProof = $order->payments->contains(fn ($p) => $p->status === 'Pending' && ! empty($p->proof_image));
    $allPaymentsVerified = $order->payments->isNotEmpty() && $order->payments->every(fn ($p) => $p->status === 'Verified');
    $isCashOnlyWithoutDownpayment = $latestPayment?->payment_method === 'Cash' && (float) $order->downpayment_amount <= 0;

    if ($order->status === 'Cancelled') {
        $pageTitle = 'Order Cancelled';
        $iconClass = 'bi-x-circle-fill text-secondary';
        $badgeLabel = 'Cancelled';
        $heading = 'Order Cancelled';
        $subtitle = 'This order has been cancelled and no payment is required.';
    } elseif ($allPaymentsVerified || ($amountDueNow <= 0 && ! $hasRejectedPayment && ! $hasPendingPayment)) {
        $pageTitle = 'Payment Verified';
        $iconClass = 'bi-check-circle-fill text-success';
        $badgeLabel = 'Payment Verified';
        $heading = $order->status === 'Confirmed' ? 'Order Confirmed' : 'Payment Verified';
        $subtitle = 'Your payment has been verified. You can track your order progress below.';
    } elseif ($hasRejectedPayment) {
        $pageTitle = 'Payment Action Required';
        $iconClass = 'bi-exclamation-triangle-fill text-danger';
        $badgeLabel = 'Payment Rejected';
        $heading = 'Payment Action Required';
        $subtitle = 'Your previous payment proof could not be verified. Please upload a clear proof of payment below.';
    } elseif ($hasPendingWithProof) {
        $pageTitle = 'Payment Under Review';
        $iconClass = 'bi-hourglass-split text-warning';
        $badgeLabel = 'Payment Under Review';
        $heading = 'Payment Under Review';
        $subtitle = 'We have your payment proof and our team is verifying it. Your order will be confirmed once verified.';
    } else {
        $pageTitle = 'Payment Pending';
        $iconClass = 'bi-clock-history text-warning';
        $badgeLabel = 'Payment Pending';
        $heading = 'Payment Pending';
        $subtitle = $isCashOnlyWithoutDownpayment
            ? 'Your order has been submitted with Cash payment and is awaiting confirmation. Pay upon pickup/delivery or switch to an online payment method below.'
            : 'Your order is not confirmed yet. Complete your payment and upload your proof below so we can verify and confirm it.';
    }
@endphp
@section('title', $pageTitle.' - JQ Food Hub')
@section('content')
<div class="card mb-4"><div class="card-body text-center py-5">
    <i class="bi {{ $iconClass }} display-5" aria-hidden="true"></i>
    <div class="mt-2 mb-2">
        @include('partials.status-badge', ['status' => $badgeLabel])
    </div>
    <h1 class="h2 fw-bold mb-2">{{ $heading }}</h1>
    <p class="lead mb-1">Reference number: <strong>JQ-{{ str_pad($order->order_id, 4, '0', STR_PAD_LEFT) }}</strong></p>
    @if($amountDueNow > 0 && $order->status !== 'Cancelled')
        <p class="mb-2">
            {{ (float) $order->downpayment_amount > 0 ? 'Required 50% down payment due now:' : 'Amount due now:' }}
            <strong class="text-danger">₱{{ number_format($amountDueNow, 2) }}</strong>
        </p>
    @endif
    <p class="text-muted col-lg-7 mx-auto mb-4">{{ $subtitle }}</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
        <a class="btn btn-outline-dark" href="{{ route('orders.show', $order) }}">View Order Details</a>
        <a class="btn btn-light border" href="{{ route('orders.index') }}">My Orders</a>
    </div>
</div></div>

@include('orders._payment', ['order' => $order])
@endsection
