@extends('layouts.admin')
@section('title', 'Manage Reviews')
@section('content')
<div class="mb-4">
    <h1 class="h3 fw-bold text-dark mb-1">Manage Reviews</h1>
    <p class="text-muted small mb-0">Approve genuine customer feedback before it appears on the public storefront.</p>
</div>
<form class="card card-body mb-4" method="GET" action="{{ route('admin.reviews.index') }}" data-autosubmit>
    <div class="row g-2 align-items-end">
        <div class="col-sm-6 col-md-4">
            <label class="form-label" for="status">Review status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All statuses</option>
                @foreach(['Pending', 'Approved', 'Hidden'] as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status === 'Hidden' ? 'Rejected / Hidden' : $status }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><button class="btn btn-jq">Filter</button></div>
        @if(request()->filled('status'))
            <div class="col-auto">
                <a class="small text-decoration-none text-danger fw-semibold" href="{{ route('admin.reviews.index') }}"><i class="bi bi-x-circle" aria-hidden="true"></i> Clear filter</a>
            </div>
        @endif
    </div>
</form>
@if($reviews->isEmpty())
    <div class="card p-5 text-center text-muted">
        <i class="bi bi-chat-left-heart fs-2 d-block mb-2" aria-hidden="true"></i>
        <div class="fw-semibold text-dark mb-1">No reviews found</div>
        <div class="small">Customer reviews matching your filter will appear here for moderation.</div>
    </div>
@else
    <div class="row g-3">
        @foreach($reviews as $review)
            <div class="col-12">
                <article class="card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                            <h2 class="h5 fw-bold mb-0">Order JQ-{{ str_pad((string) $review->order_id, 4, '0', STR_PAD_LEFT) }} &middot; {{ $review->user->full_name }}</h2>
                            @include('partials.status-badge', ['status' => $review->status])
                        </div>
                        <p class="mb-2 d-flex align-items-center gap-2">
                            <span class="text-warning" aria-label="{{ $review->rating }} out of 5 stars">
                                @for($s = 1; $s <= 5; $s++)
                                    <i class="bi {{ $s <= $review->rating ? 'bi-star-fill' : 'bi-star opacity-25' }}" aria-hidden="true"></i>
                                @endfor
                            </span>
                            <strong>{{ $review->rating }} / 5</strong>
                            <span class="text-muted">&middot; {{ $review->order->calendar->slot_date->format('M j, Y') }}</span>
                        </p>
                        <p class="mb-3 text-break">{{ $review->comment ?: 'No written comment.' }}</p>
                        <div class="d-flex flex-wrap gap-2">
                            @if($review->status !== 'Approved')
                                <form method="POST" action="{{ route('admin.reviews.status', $review) }}" data-once>
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="Approved">
                                    <button class="btn btn-sm btn-outline-success" type="submit"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Approve</button>
                                </form>
                            @endif
                            @if($review->status !== 'Hidden')
                                <form method="POST" action="{{ route('admin.reviews.status', $review) }}" data-once>
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="Hidden">
                                    <button class="btn btn-sm btn-outline-dark" type="submit"><i class="bi bi-eye-slash me-1" aria-hidden="true"></i>Reject / Hide</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" data-confirm="Delete this review permanently? This cannot be undone." data-confirm-label="Yes, delete" data-once>
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash me-1" aria-hidden="true"></i>Delete</button>
                            </form>
                        </div>
                    </div>
                </article>
            </div>
        @endforeach
    </div>
    <div class="mt-4 d-flex justify-content-center">{{ $reviews->links() }}</div>
@endif
@endsection
