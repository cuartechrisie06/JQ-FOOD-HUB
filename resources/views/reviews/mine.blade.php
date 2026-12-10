@extends('layouts.public')
@section('title', 'My Reviews')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h2 mb-0">My Reviews</h1>
    <a class="btn btn-outline-dark" href="{{ route('orders.index') }}">My Orders</a>
</div>
@if($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif
@if($orders->isEmpty())
    <div class="alert alert-light border">You can review an order after it is completed.</div>
@else
    <div class="row g-3">
        @foreach($orders as $order)
            <div class="col-12">
                <section class="card">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                            <h2 class="h5 mb-0">Order JQ-{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</h2>
                            @include('partials.status-badge', ['status' => 'Completed'])
                        </div>
                        @if($order->review)
                            @php($isThisReview = (string) old('submitted_review_id') === (string) $order->review->review_id)
                            @if($order->review->status === 'Pending')
                                <form method="POST" action="{{ route('reviews.update', $order->review) }}" data-once>
                                    @csrf @method('PUT')
                                    <input type="hidden" name="submitted_review_id" value="{{ $order->review->review_id }}">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <span class="form-label d-block">Rating</span>
                                            <div class="star-rating" role="radiogroup" aria-label="Rating out of 5">
                                                @for($rating = 5; $rating >= 1; $rating--)
                                                    <input type="radio" id="rating-{{ $order->review->review_id }}-{{ $rating }}" name="rating" value="{{ $rating }}" @checked((int) ($isThisReview ? old('rating', $order->review->rating) : $order->review->rating) === $rating) required>
                                                    <label for="rating-{{ $order->review->review_id }}-{{ $rating }}" title="{{ $rating }} out of 5 stars" aria-label="{{ $rating }} out of 5 stars"><i class="bi bi-star-fill" aria-hidden="true"></i></label>
                                                @endfor
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label" for="comment-{{ $order->review->review_id }}">Comment (optional)</label>
                                            <textarea class="form-control" id="comment-{{ $order->review->review_id }}" name="comment" rows="3" maxlength="5000" placeholder="Share what you liked about the food and service...">{{ $isThisReview ? old('comment', $order->review->comment) : $order->review->comment }}</textarea>
                                        </div>
                                        <div class="col-12 d-flex flex-wrap align-items-center gap-3">
                                            <button class="btn btn-jq" type="submit">Update Pending Review</button>
                                            <span class="badge-status badge-warning">Pending approval</span>
                                        </div>
                                    </div>
                                </form>
                            @else
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <div class="d-flex text-warning gap-1" aria-label="Rated {{ $order->review->rating }} out of 5">
                                        @for($star = 1; $star <= 5; $star++)
                                            <i class="bi {{ $star <= $order->review->rating ? 'bi-star-fill' : 'bi-star opacity-25' }}" aria-hidden="true"></i>
                                        @endfor
                                    </div>
                                    @include('partials.status-badge', ['status' => $order->review->status])
                                </div>
                                @if($order->review->comment)
                                    <p class="mb-2 text-secondary fst-italic">"{{ $order->review->comment }}"</p>
                                @endif
                                <p class="small text-muted mb-0">Your review is {{ strtolower($order->review->status) }} and can no longer be edited.</p>
                            @endif
                        @else
                            @php($isThisOrder = (string) old('submitted_order_id') === (string) $order->order_id)
                            <form method="POST" action="{{ route('reviews.store', $order) }}" data-once>
                                @csrf
                                <input type="hidden" name="submitted_order_id" value="{{ $order->order_id }}">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <span class="form-label d-block">Rating <span class="text-danger">*</span></span>
                                        <div class="star-rating" role="radiogroup" aria-label="Rating out of 5">
                                            @for($rating = 5; $rating >= 1; $rating--)
                                                <input type="radio" id="rating-order-{{ $order->order_id }}-{{ $rating }}" name="rating" value="{{ $rating }}" @checked($isThisOrder && (int) old('rating') === $rating) required>
                                                <label for="rating-order-{{ $order->order_id }}-{{ $rating }}" title="{{ $rating }} out of 5 stars" aria-label="{{ $rating }} out of 5 stars"><i class="bi bi-star-fill" aria-hidden="true"></i></label>
                                            @endfor
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="comment-order-{{ $order->order_id }}">Comment (optional)</label>
                                        <textarea class="form-control" id="comment-order-{{ $order->order_id }}" name="comment" rows="3" maxlength="5000" placeholder="Share what you liked about the food and service...">{{ $isThisOrder ? old('comment') : '' }}</textarea>
                                    </div>
                                    <div class="col-12"><button class="btn btn-jq" type="submit">Submit Review</button></div>
                                </div>
                            </form>
                        @endif
                    </div>
                </section>
            </div>
        @endforeach
    </div>
    <div class="mt-4 d-flex justify-content-center">{{ $orders->links() }}</div>
@endif
@endsection
