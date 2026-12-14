@extends('emails.layout')
@section('title', 'Catering Request Update - JQ Food Hub')
@section('content')
@php
    $date = $booking->calendar?->slot_date?->format('D, M j, Y') ?? 'your requested date';
@endphp
<h1 style="margin:0 0 12px;font-size:20px;color:#b42318;">Catering request update</h1>
<p style="margin:0 0 14px;">Hello {{ $booking->user->full_name }},</p>
<p style="margin:0 0 16px;">
    We're sorry — your catering request for <strong>{{ $booking->foodPackage?->package_name ?? 'Catering Package' }}</strong> on <strong>{{ $date }}</strong> could not be accommodated at this time.
</p>
@if($booking->rejection_reason)
    <div style="background:#fff5f5;border:1px solid #f3b8b3;border-radius:8px;padding:12px 14px;margin:0 0 16px;font-size:13px;color:#8f1b13;">
        <strong>Note from JQ Food Hub:</strong> {{ $booking->rejection_reason }}
    </div>
@endif
<p style="margin:0 0 18px;">You are welcome to pick another available date on our catering calendar or message us on Messenger to discuss custom arrangements.</p>
<p style="margin:0;">
    <a href="{{ route('menu.index', ['tab' => 'packages']) }}" style="display:inline-block;background:#171717;color:#f7c948;text-decoration:none;font-weight:bold;padding:10px 18px;border-radius:8px;">Check Open Catering Dates</a>
</p>
@endsection
