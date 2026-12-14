@extends('emails.layout')
@section('title', 'Payment Update - JQ Food Hub')
@section('content')
@php
    $order = $payment->order;
    $ref = 'JQ-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
    $verified = $payment->status === 'Verified';
@endphp
<h1 style="margin:0 0 12px;font-size:20px;color:{{ $verified ? '#0b6b4d' : '#b42318' }};">
    {{ $verified ? 'Payment verified' : 'Payment could not be verified' }} ({{ $ref }})
</h1>
<p style="margin:0 0 14px;">Hello {{ $order->user->full_name }},</p>

@if($verified)
    <p style="margin:0 0 16px;">
        Your <strong>{{ $payment->payment_type }}</strong> of <strong>PHP {{ number_format((float) $payment->amount, 2) }}</strong> ({{ $payment->payment_method }}) for order <strong>{{ $ref }}</strong> has been verified. Thank you!
    </p>
@else
    <p style="margin:0 0 14px;">
        We could not verify your <strong>{{ $payment->payment_type }}</strong> of <strong>PHP {{ number_format((float) $payment->amount, 2) }}</strong> for order <strong>{{ $ref }}</strong>.
    </p>
    @if($payment->rejection_reason)
        <div style="background:#fff5f5;border:1px solid #f3b8b3;border-radius:8px;padding:12px 14px;margin:0 0 16px;font-size:13px;color:#8f1b13;">
            <strong>Reason:</strong> {{ $payment->rejection_reason }}
        </div>
    @endif
    <p style="margin:0 0 18px;">Please open your order page below to review the GCash QR details and upload a clearer screenshot of your receipt.</p>
@endif

<p style="margin:0;">
    <a href="{{ route('orders.show', $order) }}" style="display:inline-block;background:#b42318;color:#ffffff;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:8px;">
        {{ $verified ? 'View Order Details' : 'Upload New Payment Proof' }}
    </a>
</p>
@endsection
