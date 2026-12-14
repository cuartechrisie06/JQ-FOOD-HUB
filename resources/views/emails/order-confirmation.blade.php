@extends('emails.layout')
@section('title', 'Order Confirmed - JQ Food Hub')
@section('content')
@php
    $ref = 'JQ-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
@endphp
<h1 style="margin:0 0 12px;font-size:20px;color:#0b6b4d;">Order confirmed ({{ $ref }})</h1>
<p style="margin:0 0 14px;">Hello {{ $order->user->full_name }},</p>
<p style="margin:0 0 16px;">Your order <strong>{{ $ref }}</strong> has been confirmed! We have attached a calendar invite for your convenience.</p>

<div style="background:#f8f9fa;border:1px solid #e5e7eb;border-radius:8px;padding:14px 16px;margin:0 0 16px;font-size:13px;">
    <div><strong>Scheduled for:</strong> {{ $order->calendar->slot_date->format('D, M j, Y') }} at {{ \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') }}</div>
    <div><strong>Fulfillment:</strong> {{ $order->fulfillment_method }}@if($order->delivery_address) &mdash; {{ $order->delivery_address }}@endif</div>
    <div><strong>Total:</strong> PHP {{ number_format((float) $order->total_amount, 2) }}</div>
</div>

@if($order->items->isNotEmpty())
    <table role="presentation" width="100%" cellspacing="0" cellpadding="6" style="border-collapse:collapse;font-size:13px;margin:0 0 18px;">
        <thead>
            <tr style="border-bottom:2px solid #171717;">
                <th align="left">Item</th>
                <th align="center">Qty</th>
                <th align="right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr style="border-bottom:1px solid #eeeeee;">
                    <td>{{ $item->display_name }}</td>
                    <td align="center">{{ $item->quantity }}</td>
                    <td align="right">PHP {{ number_format((float) $item->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

<p style="margin:0;">
    <a href="{{ route('orders.show', $order) }}" style="display:inline-block;background:#b42318;color:#ffffff;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:8px;">Track Your Order</a>
</p>
@endsection
