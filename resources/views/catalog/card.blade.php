@php
    $role = auth()->check() ? auth()->user()->role->role_name : null;
    $inStock = $product->is_available && $product->stock_qty > 0;
@endphp
<div class="card h-100 card-hover position-relative product-card">
    <div class="image-container-overflow position-relative bg-light">
        <a href="{{ route('products.show', $product) }}" class="d-block" tabindex="-1" aria-hidden="true">
            <img class="product-image" src="{{ $product->image_url }}" data-fallback="{{ asset('images/placeholder-product.svg') }}" alt="" loading="lazy" width="600" height="450">
        </a>
        <div class="position-absolute top-0 end-0 m-2">
            @if(! $inStock)
                <span class="badge-status badge-secondary shadow-sm"><i class="bi bi-x-circle-fill" aria-hidden="true"></i> Sold out</span>
            @elseif($product->stock_qty <= 5)
                <span class="badge-status badge-warning shadow-sm"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> Low stock</span>
            @else
                <span class="badge-status badge-success shadow-sm"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Available</span>
            @endif
        </div>
    </div>

    <div class="card-body d-flex flex-column p-3">
        @if($product->category)
            <div class="small text-muted fw-semibold mb-1">{{ $product->category->category_name }}</div>
        @endif
        <h3 class="h6 fw-bold mb-1">
            <a href="{{ route('products.show', $product) }}" class="text-decoration-none text-dark hover-red">{{ $product->product_name }}</a>
        </h3>
        @if($product->description && strcasecmp(trim($product->description), trim($product->product_name)) !== 0)
            <p class="small text-muted mb-2 line-clamp-2">{{ $product->description }}</p>
        @endif

        <div class="d-flex align-items-baseline gap-1 mt-auto mb-2 pt-1">
            <span class="fs-5 fw-extrabold text-danger">₱{{ number_format($product->unit_price, 2) }}</span>
            <span class="text-muted small">/ {{ $product->unit }}</span>
        </div>

        <div class="pt-1">
            @if(! $inStock)
                <button class="btn btn-sm btn-outline-secondary w-100 py-2" type="button" disabled>Sold out</button>
            @elseif($role === 'Customer')
                <form method="POST" action="{{ route('cart.store', $product) }}" data-once>
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    <button class="btn btn-sm btn-jq w-100 py-2" type="submit">
                        <i class="bi bi-cart-plus-fill" aria-hidden="true"></i> Add to Cart
                    </button>
                </form>
            @elseif($role === null)
                <a class="btn btn-sm btn-jq w-100 py-2" href="{{ route('login') }}">
                    <i class="bi bi-cart-plus-fill" aria-hidden="true"></i> Add to Cart
                    <span class="visually-hidden">(log in required)</span>
                </a>
            @endif
        </div>
    </div>
</div>
