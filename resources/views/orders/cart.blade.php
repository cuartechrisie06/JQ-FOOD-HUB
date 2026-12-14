@extends('layouts.public')
@section('title', 'Shopping Cart - JQ Food Hub')
@section('content')

<div class="mb-4">
    <h1 class="h2 fw-bold text-dark mb-1">Your Shopping Cart</h1>
    <p class="text-muted">Change a quantity and the cart updates by itself.</p>
</div>

@if($items->isEmpty())
    <div class="card p-5 text-center my-4">
        <div class="display-5 text-muted mb-3"><i class="bi bi-cart-x" aria-hidden="true"></i></div>
        <h2 class="h4 fw-bold text-dark mb-2">Your cart is currently empty</h2>
        <p class="text-muted col-md-5 mx-auto mb-4">Looks like you haven't added any of our delicious lumpia or food items yet.</p>
        <div>
            <a class="btn btn-jq px-4" href="{{ route('products.index') }}">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Browse Products
            </a>
        </div>
    </div>
@else
    @if($errors->has('cart'))
        <div class="alert alert-danger alert-dismissible fade show mb-4 d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-5" aria-hidden="true"></i>
            <div>{{ $errors->first('cart') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            {{-- One responsive list instead of a 5-column table, so phones never scroll sideways --}}
            <div class="card overflow-hidden mb-3">
                @foreach($items as $item)
                    @php($p = $item['product'])
                    <div class="cart-line align-items-center flex-wrap">
                        <a href="{{ route('products.show', $p) }}" tabindex="-1" aria-hidden="true">
                            <img src="{{ $p->image_url }}" data-fallback="{{ asset('images/placeholder-product.svg') }}" alt="" width="72" height="72">
                        </a>

                        <div class="flex-grow-1" style="min-width: 150px;">
                            <a href="{{ route('products.show', $p) }}" class="fw-bold text-dark text-decoration-none hover-red">{{ $p->product_name }}</a>
                            @if($item['selected_options'])
                                <div class="mt-1">
                                    <span class="badge bg-warning-subtle text-dark border border-warning-subtle">{{ $item['selected_options'] }}</span>
                                </div>
                            @endif
                            <div class="small text-muted">₱{{ number_format($item['unit_price'], 2) }} / {{ $item['unit_label'] }}</div>
                            @if(! $p->is_available || $p->stock_qty <= 0)
                                <span class="badge-status badge-danger mt-1"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Out of stock</span>
                            @elseif(! $item['options_valid'])
                                <span class="badge-status badge-warning mt-1"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Please re-select options</span>
                            @elseif($item['product_total_qty'] > $p->stock_qty)
                                <span class="badge-status badge-warning mt-1"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Only {{ $p->stock_qty }} left</span>
                            @endif
                        </div>

                        <div class="cart-line-controls d-flex align-items-center gap-3 ms-auto flex-wrap justify-content-between justify-content-sm-end">
                            @php($lineInputId = 'qty-'.substr(md5($item['key']), 0, 10))
                            <form method="POST" action="{{ route('cart.update', $p) }}" data-qty-autosubmit>
                                @csrf @method('PATCH')
                                <input type="hidden" name="cart_key" value="{{ $item['key'] }}">
                                <label class="visually-hidden" for="{{ $lineInputId }}">Quantity for {{ $p->product_name }}@if($item['selected_options']) ({{ $item['selected_options'] }})@endif</label>
                                @include('partials.qty-stepper', ['id' => $lineInputId, 'value' => $item['quantity'], 'max' => max(1, (int) $p->stock_qty)])
                                <noscript><button class="btn btn-sm btn-outline-secondary ms-1" type="submit">Update</button></noscript>
                            </form>

                            <div class="d-flex align-items-center gap-2 ms-auto ms-sm-0">
                                <div class="fw-extrabold text-danger text-nowrap text-end" style="min-width: 88px;">
                                    ₱{{ number_format($item['subtotal'], 2) }}
                                </div>

                                <form method="POST" action="{{ route('cart.destroy', $p) }}" data-once>
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="cart_key" value="{{ $item['key'] }}">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove {{ $p->product_name }}@if($item['selected_options']) ({{ $item['selected_options'] }})@endif from cart" title="Remove item">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <a href="{{ route('products.index') }}" class="btn btn-outline-dark btn-sm px-3">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Continue Shopping
            </a>
        </div>

        <div class="col-lg-4">
            <div class="card p-4 sticky-panel">
                <h2 class="h5 fw-bold text-dark mb-3">Order Summary</h2>

                <div class="d-flex justify-content-between mb-2 small text-secondary">
                    <span>Items total</span>
                    <span class="fw-semibold">₱{{ number_format($total, 2) }}</span>
                </div>

                <hr class="my-2 border-secondary-subtle">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold fs-6">Estimated total</span>
                    <span class="fs-4 fw-extrabold text-danger">₱{{ number_format($total, 2) }}</span>
                </div>

                @if(($estimatedDownpayment ?? 0) > 0)
                    <div class="alert alert-warning small py-2 px-3 mb-3">
                        <i class="bi bi-info-circle-fill me-1" aria-hidden="true"></i>
                        <strong>{{ $estimatedOrderType }} order:</strong> A 50% down payment (<strong>₱{{ number_format($estimatedDownpayment, 2) }}</strong>) is required before confirmation.
                    </div>
                @endif

                @if($items->every(fn ($item) => $item['product']->is_available && $item['options_valid'] && $item['product']->stock_qty >= $item['product_total_qty']))
                    <a class="btn btn-jq btn-lg w-100 py-3" href="{{ route('checkout.create') }}">
                        Proceed to Checkout <i class="bi bi-arrow-right" aria-hidden="true"></i>
                    </a>
                @else
                    <div class="alert alert-warning small mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i> Please update quantities or remove out-of-stock products before checking out.
                    </div>
                @endif

                <p class="mt-4 pt-3 border-top text-muted small mb-0">
                    <i class="bi bi-clock-history text-warning me-1" aria-hidden="true"></i>
                    Pickup or delivery, and any lead times, are set at checkout.
                </p>
            </div>
        </div>
    </div>
@endif

@endsection
