@extends('emails.layout')
@section('title', 'Catering Request Approved - JQ Food Hub')
@section('content')
@php
    $ref = 'JQ-'.str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT);
@endphp
<h1 style="margin:0 0 12px;font-size:20px;color:#0b6b4d;">Your catering request was approved</h1>
<p style="margin:0 0 14px;">Hello {{ $order->user->full_name }},</p>
<p style="margin:0 0 16px;">
    Your catering request for <strong>{{ $order->calendar->slot_date->format('D, M j, Y') }}</strong> at <strong>{{ \Illuminate\Support\Carbon::parse($order->fulfillment_time)->format('g:i A') }}</strong> has been approved. Your reference number is <strong>{{ $ref }}</strong>.
</p>
<div style="background:#fff9db;border:1px solid #f0d36b;border-radius:8px;padding:14px 16px;margin:0 0 18px;font-size:13px;">
    <div><strong>Required 50% Down Payment:</strong> <span style="color:#b42318;font-weight:bold;">PHP {{ number_format((float) $order->downpayment_amount, 2) }}</span></div>
    <div><strong>Total Package Estimate:</strong> PHP {{ number_format((float) $order->total_amount, 2) }}</div>
    <div style="margin-top:6px;color:#555555;">The remaining balance is payable on the event date.</div>
</div>
<p style="margin:0;">
    <a href="{{ route('orders.show', $order) }}" style="display:inline-block;background:#b42318;color:#ffffff;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:8px;">View GCash QR &amp; Upload Proof</a>
</p>
@endsection
