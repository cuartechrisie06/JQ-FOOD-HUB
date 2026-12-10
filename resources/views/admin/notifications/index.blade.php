@extends('layouts.admin')
@section('title', 'Notifications - Admin')
@section('content')

@php($unreadTotal = auth()->user()->notifications()->where('is_read', false)->count())
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Notifications</h1>
        <p class="text-muted small mb-0">Alerts for new orders, payment submissions, and catering requests.</p>
    </div>
    <form method="POST" action="{{ route('admin.notifications.read-all') }}" data-once>
        @csrf
        <button class="btn btn-sm btn-outline-dark" type="submit" @disabled($unreadTotal === 0)>
            <i class="bi bi-check2-all me-1" aria-hidden="true"></i> Mark All Read
        </button>
    </form>
</div>

<div class="card overflow-hidden">
    <div class="list-group list-group-flush">
        @forelse($notifications as $notification)
            <div class="list-group-item {{ $notification->is_read ? '' : 'list-group-item-warning' }} d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <strong class="text-dark">{{ $notification->type }}</strong>
                        <small class="text-muted">{{ $notification->created_at->format('M j, Y g:i A') }}</small>
                    </div>
                    <div class="small text-secondary mt-1">{{ $notification->message }}</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    @if($notification->order)
                        <a class="btn btn-sm btn-jq" href="{{ route('admin.orders.show', $notification->order) }}">
                            View Order
                        </a>
                    @elseif($notification->type === 'Catering Request')
                        <a class="btn btn-sm btn-jq" href="{{ route('admin.orders.index', ['tab' => 'catering', 'booking_status' => 'Pending']) }}">
                            Review Requests
                        </a>
                    @endif
                    @if(! $notification->is_read)
                        <form method="POST" action="{{ route('admin.notifications.read', $notification) }}" data-once>
                            @csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-dark" type="submit">Mark read</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="list-group-item text-muted text-center py-5">No notifications yet.</div>
        @endforelse
    </div>
</div>
<div class="mt-3 d-flex justify-content-center">{{ $notifications->links() }}</div>
@endsection
