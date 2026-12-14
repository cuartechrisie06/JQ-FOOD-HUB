@extends('emails.layout')
@section('title', 'Order Received - JQ Food Hub')
@section('content')
@php
    $ref = 'JQ-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
    $payment = $order->payments->first();
    $amountDue = $payment ? (float) $payment->amount : (float) $order->total_amount;
@endphp
<h1 style="margin:0 0 12px;font-size:20px;color:#171717;">We received your order ({{ $ref }})</h1>
<p style="margin:0 0 14px;">Hello {{ $order->user->full_name }},</p>
<p style="margin:0 0 16px;">Thank you for ordering from JQ Food Hub! Here is a summary of your {{ strtolower($order->order_type) }} order:</p>

<div style="background:#f8f9fa;border:1px solid #e5e7eb;border-radius:8px;padding:14px 16px;margin:0 0 16px;font-size:13px;">
    <div><strong>Reference:</strong> {{ $ref }}</div>
    <div><strong>Schedule:</strong> {{ $order->calendar->slot_date->format('D, M j, Y') }} at {{ \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') }}</div>
    <div><strong>Fulfillment:</strong> {{ $order->fulfillment_method }}@if($order->delivery_address) &mdash; {{ $order->delivery_address }}@endif</div>
    @if($payment)
        <div><strong>Payment Method:</strong> {{ $payment->payment_method }} ({{ $payment->payment_type }})</div>
    @endif
</div>

@if($order->items->isNotEmpty())
    <table role="presentation" width="100%" cellspacing="0" cellpadding="6" style="border-collapse:collapse;font-size:13px;margin:0 0 16px;">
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
        <tfoot>
            <tr>
                <td colspan="2" align="right" style="padding-top:10px;"><strong>Order Total:</strong></td>
                <td align="right" style="padding-top:10px;"><strong style="color:#b42318;">PHP {{ number_format((float) $order->total_amount, 2) }}</strong></td>
            </tr>
            @if((float) $order->downpayment_amount > 0)
                <tr>
                    <td colspan="2" align="right"><strong>Required 50% Down Payment:</strong></td>
                    <td align="right"><strong style="color:#b42318;">PHP {{ number_format($amountDue, 2) }}</strong></td>
                </tr>
            @endif
        </tfoot>
    </table>
@endif

@if($payment && $payment->payment_method !== 'Cash')
    <p style="margin:0 0 18px;">Please open your order page to scan our GCash QR code and upload your payment receipt so we can verify and confirm your order.</p>
@else
    <p style="margin:0 0 18px;">You can track your order status anytime or switch to online payment from your order page.</p>
@endif

<p style="margin:0;">
    <a href="{{ route('orders.confirmation', $order) }}" style="display:inline-block;background:#b42318;color:#ffffff;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:8px;">View Order &amp; Payment Details</a>
</p>
@endsection
