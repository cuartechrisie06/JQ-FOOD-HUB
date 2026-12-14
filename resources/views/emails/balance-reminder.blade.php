@extends('emails.layout')
@section('title', 'Balance Payment Reminder - JQ Food Hub')
@section('content')
@php
    $ref = 'JQ-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
    $pay = config('jqfood.payments', []);
@endphp
<h1 style="margin:0 0 12px;font-size:20px;color:#b42318;">Remaining balance reminder ({{ $ref }})</h1>
<p style="margin:0 0 14px;">Hello {{ $order->user->full_name }},</p>
<p style="margin:0 0 16px;">
    This is a friendly reminder that your order <strong>{{ $ref }}</strong> still has an unpaid balance due on your scheduled date.
</p>

<div style="background:#fff9db;border:1px solid #f0d36b;border-radius:8px;padding:14px 16px;margin:0 0 16px;font-size:13px;">
    <div><strong>Order Total:</strong> PHP {{ number_format((float) $order->total_amount, 2) }}</div>
    <div><strong>Verified Paid:</strong> PHP {{ number_format($verifiedPaid, 2) }}</div>
    <div style="margin-top:6px;font-size:15px;">
        <strong>Remaining Balance Due:</strong>
        <strong style="color:#b42318;">PHP {{ number_format($remainingBalance, 2) }}</strong>
    </div>
</div>

<div style="background:#f8f9fa;border:1px solid #e5e7eb;border-radius:8px;padding:14px 16px;margin:0 0 18px;font-size:13px;">
    <div><strong>Schedule:</strong> {{ $order->calendar->slot_date->format('D, M j, Y') }} at {{ \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') }}</div>
    <div><strong>Fulfillment:</strong> {{ $order->fulfillment_method }}@if($order->delivery_address) &mdash; {{ $order->delivery_address }}@endif</div>
</div>

<p style="margin:0 0 18px;">
    You may settle the remaining balance via <strong>Cash</strong> upon {{ strtolower($order->fulfillment_method) }}, or pay ahead via <strong>{{ $pay['ewallet_name'] ?? 'GCash' }}</strong>@if(! empty($pay['ewallet_account_name'])) ({{ $pay['ewallet_account_name'] }})@endif and upload your receipt on your order page.
</p>

<p style="margin:0;">
    <a href="{{ route('orders.show', $order) }}" style="display:inline-block;background:#b42318;color:#ffffff;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:8px;">View Order &amp; Settle Balance</a>
</p>
@endsection
