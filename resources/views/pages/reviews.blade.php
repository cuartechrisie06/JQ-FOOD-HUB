@extends('layouts.public')
@section('title', 'Customer Reviews - JQ Food Hub')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <p class="small fw-bold text-danger mb-1"><i class="bi bi-chat-quote-fill" aria-hidden="true"></i> Verified Feedback</p>
        <h1 class="h2 fw-bold mb-0">Customer Reviews</h1>
    </div>
    @if(auth()->check() && auth()->user()->role->role_name === 'Customer')
        <a class="btn btn-jq" href="{{ route('reviews.mine') }}">
            <i class="bi bi-star-fill" aria-hidden="true"></i> Review a Completed Order
        </a>
    @endif
</div>

<section class="card border-warning mb-4" aria-label="Customer rating summary">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Overall Customer Rating</h2>
            @if($approvedReviewCount)
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-2 fw-extrabold text-dark">{{ number_format($averageRating, 1) }}</span>
                    <div>
                        <div class="d-flex text-warning gap-1" aria-label="Average rating {{ number_format($averageRating, 1) }} out of 5">
                            @for($star = 1; $star <= 5; $star++)
                                <i class="bi {{ $star <= round($averageRating) ? 'bi-star-fill' : 'bi-star opacity-25' }}" aria-hidden="true"></i>
                            @endfor
                        </div>
                        <div class="small text-muted">Based on {{ $approvedReviewCount }} approved {{ \Illuminate\Support\Str::plural('review', $approvedReviewCount) }}</div>
                    </div>
                </div>
            @else
                <p class="text-muted mb-0">No approved ratings yet.</p>
            @endif
        </div>
        <div class="small text-muted">
            <i class="bi bi-patch-check-fill text-success me-1" aria-hidden="true"></i>
            Only verified customers with completed orders can submit reviews. All reviews are moderated before appearing here.
        </div>
    </div>
</section>
@if($reviews->isEmpty())
    <div class="card p-5 text-center">
        <div class="display-5 text-warning mb-2"><i class="bi bi-chat-heart" aria-hidden="true"></i></div>
        <h2 class="h4 fw-bold text-dark mb-2">No approved reviews yet</h2>
        <p class="text-muted col-md-6 mx-auto mb-4">
            We only publish genuine feedback from customers who have completed an order. Once you receive your order, you can share your rating and review from your account.
        </p>
        <div>
            @if(auth()->check() && auth()->user()->role->role_name === 'Customer')
                <a class="btn btn-jq px-4" href="{{ route('reviews.mine') }}">
                    <i class="bi bi-star-fill" aria-hidden="true"></i> Leave Feedback on a Completed Order
                </a>
            @else
                <a class="btn btn-jq px-4" href="{{ route('menu.index') }}">
                    <i class="bi bi-journal-richtext" aria-hidden="true"></i> Browse Our Menu
                </a>
            @endif
        </div>
    </div>
@else
    <div class="row g-3">
        @foreach($reviews as $review)
            <div class="col-12 col-md-6 col-lg-4">@include('reviews.card', ['review' => $review])</div>
        @endforeach
    </div>
    <div class="mt-4 d-flex justify-content-center">{{ $reviews->links() }}</div>
@endif
@endsection
