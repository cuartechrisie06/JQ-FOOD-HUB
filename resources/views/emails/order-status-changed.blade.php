@extends('emails.layout')
@section('title', 'Order Status Update - JQ Food Hub')
@section('content')
@php
    $ref = 'JQ-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
@endphp
<h1 style="margin:0 0 12px;font-size:20px;color:#171717;">Order status update ({{ $ref }})</h1>
<p style="margin:0 0 14px;">Hello {{ $order->user->full_name }},</p>
<p style="margin:0 0 16px;">Your order <strong>{{ $ref }}</strong> changed from <strong>{{ $previousStatus }}</strong> to <strong style="color:#b42318;">{{ $newStatus }}</strong>.</p>

<div style="background:#f8f9fa;border:1px solid #e5e7eb;border-radius:8px;padding:14px 16px;margin:0 0 18px;font-size:13px;">
    <div><strong>Schedule:</strong> {{ $order->calendar->slot_date->format('D, M j, Y') }} at {{ \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') }}</div>
    <div><strong>Fulfillment:</strong> {{ $order->fulfillment_method }}@if($order->delivery_address) &mdash; {{ $order->delivery_address }}@endif</div>
</div>

@if($newStatus === 'Completed')
    <p style="margin:0 0 18px;">Thank you for ordering with JQ Food Hub! We would love to hear your feedback on your order.</p>
@endif

<p style="margin:0;">
    <a href="{{ route('orders.show', $order) }}" style="display:inline-block;background:#b42318;color:#ffffff;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:8px;">View Order Details</a>
</p>
@endsection
