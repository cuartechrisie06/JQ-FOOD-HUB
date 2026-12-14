@extends('layouts.admin')
@section('title', 'Order JQ-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT).' - Admin')
@section('content')

@php
    $ref = 'JQ-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
    $allowed = collect($transitions->allowedTransitions($order));
    $forward = $allowed->reject(fn ($s) => $s === 'Cancelled')->values();
    $canCancel = $allowed->contains('Cancelled');
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <nav aria-label="breadcrumb" class="mb-1">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('admin.orders.index') }}" class="text-decoration-none text-muted">Orders</a></li>
                <li class="breadcrumb-item active fw-semibold" aria-current="page">{{ $ref }}</li>
            </ol>
        </nav>
        <div class="d-flex align-items-center gap-2">
            <h1 class="h3 fw-bold text-dark mb-0">Order {{ $ref }}</h1>
            @include('partials.status-badge', ['status' => $order->status])
            <span class="badge bg-light text-secondary border">{{ $order->order_type }}</span>
        </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.orders.print', $order) }}" target="_blank" rel="noopener">
            <i class="bi bi-printer me-1" aria-hidden="true"></i> Print Order Slip
        </a>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.orders.index') }}">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to Orders
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        {{-- Customer & Fulfillment --}}
        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-person-lines-fill text-danger me-1" aria-hidden="true"></i> Customer &amp; Fulfillment</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="small text-muted">Customer</div>
                        <div class="fw-bold text-dark">{{ $order->user->full_name }}</div>
                        <div class="small text-muted">{{ $order->user->email }} &middot; {{ $order->user->phone }}</div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Fulfillment</div>
                        <div class="fw-bold text-dark">
                            <i class="bi {{ $order->fulfillment_method === 'Delivery' ? 'bi-truck' : 'bi-shop' }} me-1" aria-hidden="true"></i>
                            {{ $order->fulfillment_method }}
                        </div>
                        <div class="small text-muted">
                            {{ $order->calendar->slot_date->format('D, M j, Y') }}
                            @if($order->fulfillment_time)&middot; {{ \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') }}@endif
                        </div>
                    </div>
                    @if($order->delivery_address)
                        <div class="col-12">
                            <div class="small text-muted">Delivery Address / Event Venue</div>
                            <div class="fw-semibold text-dark">{{ $order->delivery_address }}</div>
                        </div>
                    @endif
                    @if($order->booking)
                        <div class="col-md-4">
                            <div class="small text-muted">Event Type</div>
                            <div class="fw-semibold">{{ $order->booking->event_type }}</div>
                        </div>
                        <div class="col-md-4">
                            <div class="small text-muted">Guests</div>
                            <div class="fw-semibold">{{ $order->booking->guest_count }} pax</div>
                        </div>
                        @if($order->booking->drink_option)
                            <div class="col-md-4">
                                <div class="small text-muted">Drink Option</div>
                                <div class="fw-semibold">{{ $order->booking->drink_option }}</div>
                            </div>
                        @endif
                    @endif
                    @if($order->notes)
                        <div class="col-12">
                            <div class="small text-muted">Special Instructions / Notes</div>
                            <div class="p-2 rounded bg-light border small">{{ $order->notes }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Line Items --}}
        <div class="card mb-4 overflow-hidden">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-basket2-fill text-danger me-1" aria-hidden="true"></i> Order Items</h2>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Unit Price</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td class="fw-semibold text-dark">
                                    {{ $item->product->product_name ?? $item->foodPackage->package_name ?? 'Item' }}
                                    @if($item->selected_options)
                                        <span class="badge bg-light text-dark border ms-1 fw-semibold">{{ $item->selected_options }}</span>
                                    @endif
                                </td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end">₱{{ number_format((float) $item->unit_price, 2) }}</td>
                                <td class="text-end fw-semibold">₱{{ number_format((float) $item->subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-light">
                        <tr>
                            <th colspan="3" class="text-end">Order Total</th>
                            <th class="text-end text-danger fs-5">₱{{ number_format((float) $order->total_amount, 2) }}</th>
                        </tr>
                        <tr>
                            <th colspan="3" class="text-end small text-muted">Verified Paid</th>
                            <th class="text-end small text-success">₱{{ number_format($verifiedPaid, 2) }}</th>
                        </tr>
                        <tr>
                            <th colspan="3" class="text-end small text-muted">Remaining Balance</th>
                            <th class="text-end small {{ $remainingBalance > 0 ? 'text-danger' : 'text-success' }}">₱{{ number_format($remainingBalance, 2) }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        {{-- Payments History --}}
        <div class="card mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-cash-coin text-danger me-1" aria-hidden="true"></i> Payment Records</h2>
                @if($remainingBalance === 0.0)
                    <span class="badge-status badge-success">Paid in Full</span>
                @else
                    <span class="badge-status badge-warning">Balance: ₱{{ number_format($remainingBalance, 2) }}</span>
                @endif
            </div>
            <div class="card-body">
                @forelse($order->payments as $payment)
                    <div class="p-3 border rounded mb-3 bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-bold text-dark">{{ $payment->payment_type }} &mdash; ₱{{ number_format((float) $payment->amount, 2) }}</div>
                                <div class="small text-muted">
                                    {{ $payment->payment_method }}
                                    @if($payment->reference_no)&middot; Ref: <strong>{{ $payment->reference_no }}</strong>@endif
                                    @if($payment->submitted_at)&middot; {{ $payment->submitted_at->format('M j, Y g:i A') }}@endif
                                </div>
                                @if($payment->status === 'Verified' && $payment->verifier)
                                    <div class="small text-success mt-1">Verified by {{ $payment->verifier->full_name }}</div>
                                @elseif($payment->status === 'Rejected' && $payment->rejection_reason)
                                    <div class="small text-danger mt-1"><strong>Rejection reason:</strong> {{ $payment->rejection_reason }}</div>
                                @endif
                            </div>
                            @include('partials.status-badge', ['status' => $payment->status])
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                            @if($payment->proof_image)
                                <button type="button"
                                        class="btn btn-sm btn-outline-dark"
                                        data-bs-toggle="modal"
                                        data-bs-target="#proofPreviewModal"
                                        data-proof-url="{{ route('payments.proof.show', $payment) }}"
                                        data-proof-title="Payment Proof &mdash; {{ $ref }} ({{ $payment->payment_type }})">
                                    <i class="bi bi-eye me-1" aria-hidden="true"></i> Preview Proof
                                </button>
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('payments.proof.show', $payment) }}" target="_blank" rel="noopener" aria-label="Open payment proof in new tab" title="Open in new tab">
                                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                </a>
                            @endif

                            @if($payment->status === 'Pending' && $order->status !== 'Cancelled')
                                <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" data-once>
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm btn-jq" type="submit" @disabled($payment->payment_method !== 'Cash' && ! $payment->proof_image)>Verify</button>
                                </form>
                                <button class="btn btn-sm btn-outline-danger"
                                        type="button"
                                        data-bs-toggle="modal"
                                        data-bs-target="#rejectPaymentModal"
                                        data-reject-action="{{ route('admin.payments.reject', $payment) }}"
                                        data-reject-label="{{ $ref }} ({{ $payment->payment_type }})">
                                    Reject
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-muted small mb-0">No payment records yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        {{-- Status Transitions --}}
        <div class="card mb-4">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-0">Order Status Actions</h2>
            </div>
            <div class="card-body">
                @if($order->status === 'Pending' && $forward->isEmpty())
                    <div class="alert alert-warning small py-2 px-3 mb-3" role="status">
                        <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>
                        @if(in_array($order->order_type, ['Bulk', 'Packed Lunch', 'Catering'], true))
                            Verify the required <strong>50% down payment</strong> in the Payments section before confirming this order.
                        @else
                            Verify the customer's <strong>online payment</strong> in the Payments section before confirming this order.
                        @endif
                    </div>
                @endif
                @if($allowed->isNotEmpty())
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="d-grid gap-2" data-once>
                        @csrf @method('PATCH')
                        @foreach($forward as $index => $status)
                            <button class="btn {{ $index === 0 ? 'btn-jq' : 'btn-outline-dark' }}" type="submit" name="status" value="{{ $status }}">
                                Mark {{ $status }}
                            </button>
                        @endforeach
                        @if($canCancel)
                            <button class="btn btn-outline-danger" type="submit" name="status" value="Cancelled"
                                    data-confirm="Cancel order {{ $ref }}? If already confirmed, stock is restored."
                                    data-confirm-label="Yes, cancel order">
                                Cancel Order
                            </button>
                        @endif
                    </form>
                @else
                    <p class="text-muted small mb-0">This order is finalized ({{ $order->status }}).</p>
                @endif
            </div>
        </div>

        {{-- Record Balance Payment --}}
        @if($remainingBalance > 0 && $order->status !== 'Cancelled')
            <div class="card mb-4 border-warning">
                <div class="card-header bg-warning-subtle py-3">
                    <h2 class="h6 fw-bold mb-0"><i class="bi bi-plus-circle-fill text-danger me-1" aria-hidden="true"></i> Record Balance Payment</h2>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-3">
                        Record cash or online balance received on pickup, delivery, or event date. Remaining balance: <strong class="text-danger">₱{{ number_format($remainingBalance, 2) }}</strong>.
                    </p>
                    <form method="POST" action="{{ route('admin.orders.balance-payment', $order) }}" class="d-grid gap-3" data-once>
                        @csrf
                        <div>
                            <label class="form-label small" for="balance_method">Payment Method</label>
                            <select id="balance_method" name="payment_method" class="form-select" required>
                                <option value="Cash">Cash</option>
                                <option value="E-Wallet">E-Wallet</option>
                                <option value="Bank Transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label small" for="balance_amount">Amount Received (₱)</label>
                            <input id="balance_amount" name="amount" type="number" step="0.01" min="0.01" max="{{ number_format($remainingBalance, 2, '.', '') }}" value="{{ number_format($remainingBalance, 2, '.', '') }}" class="form-control" required>
                        </div>
                        <div>
                            <label class="form-label small" for="balance_ref">Reference No. <span class="text-muted">(optional)</span></label>
                            <input id="balance_ref" name="reference_no" type="text" maxlength="50" class="form-control" placeholder="Receipt or transfer ref">
                        </div>
                        <button class="btn btn-jq" type="submit">
                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Record &amp; Verify Payment
                        </button>
                    </form>

                    <hr class="my-3">
                    <form method="POST" action="{{ route('admin.orders.balance-reminder', $order) }}" class="d-grid gap-1" data-once>
                        @csrf
                        <button class="btn btn-sm btn-outline-dark" type="submit">
                            <i class="bi bi-bell me-1" aria-hidden="true"></i> Send Balance Reminder Email
                        </button>
                        @if(! empty($lastBalanceReminder))
                            <div class="small text-muted text-center">
                                Last sent {{ $lastBalanceReminder->created_at->format('M j, Y g:i A') }}
                            </div>
                        @endif
                    </form>
                </div>
            </div>
        @endif
    </div>
</div>

@include('admin.orders._payment-modals')

@endsection
