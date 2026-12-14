@php
    $role = auth()->check() ? auth()->user()->role->role_name : null;
    $inStock = $product->is_available && $product->stock_qty > 0;
    $priceOptions = $product->normalizedPriceOptions();
    $variantOptions = $product->normalizedVariantOptions();
    $defaultOption = $priceOptions[0] ?? null;
    $displayPrice = $defaultOption ? $defaultOption['price'] : (float) $product->unit_price;
    $displayUnit = $defaultOption ? $defaultOption['label'] : $product->unit;
    $cardUid = 'card-'.$product->product_id.'-'.substr(md5(uniqid('', true)), 0, 6);
@endphp
<div class="card h-100 card-hover position-relative product-card" data-product-options-scope>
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

        <div class="d-flex align-items-baseline gap-1 mb-2 pt-1">
            <span class="fs-5 fw-extrabold text-danger" data-option-price>₱{{ number_format($displayPrice, 2) }}</span>
            <span class="text-muted small">/ <span data-option-unit>{{ $displayUnit }}</span></span>
        </div>

        @if(! $inStock)
            @if($priceOptions !== [] || $variantOptions !== [])
                <div class="small text-muted mb-2">
                    @foreach($priceOptions as $opt)
                        <span class="badge bg-light text-dark border me-1 mb-1">{{ $opt['label'] }} · ₱{{ number_format($opt['price'], 0) }}</span>
                    @endforeach
                    @if($variantOptions !== [])
                        <div class="mt-1">Choices: {{ implode(' / ', $variantOptions) }}</div>
                    @endif
                </div>
            @endif
            <div class="mt-auto pt-2">
                <button class="btn btn-sm btn-outline-secondary w-100 py-2" type="button" disabled>Sold out</button>
            </div>
        @elseif($role === 'Customer')
            <form method="POST" action="{{ route('cart.store', $product) }}" class="d-flex flex-column flex-grow-1" data-once data-option-validate>
                @csrf
                <input type="hidden" name="quantity" value="1">

                @if($priceOptions !== [])
                    <div class="mb-2">
                        <div class="option-group-label">Pack size</div>
                        <div class="option-pills" role="radiogroup" aria-label="Pack size for {{ $product->product_name }}">
                            @foreach($priceOptions as $optIndex => $opt)
                                @php $optId = $cardUid.'-size-'.$optIndex; @endphp
                                <label class="option-pill" for="{{ $optId }}">
                                    <input
                                        type="radio"
                                        id="{{ $optId }}"
                                        name="price_option"
                                        value="{{ $opt['label'] }}"
                                        data-price-option-input
                                        data-price="{{ number_format($opt['price'], 2, '.', '') }}"
                                        data-unit="{{ $opt['label'] }}"
                                        @checked($optIndex === 0)
                                        required
                                    >
                                    <span>{{ $opt['label'] }} <strong>₱{{ number_format($opt['price'], 0) }}</strong></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($variantOptions !== [])
                    <div class="mb-2" data-required-option-group>
                        <div class="option-group-label">Choose filling <span class="text-danger">*</span></div>
                        <div class="option-pills" role="radiogroup" aria-label="Choose filling for {{ $product->product_name }}">
                            @foreach($variantOptions as $varIndex => $variant)
                                @php $varId = $cardUid.'-var-'.$varIndex; @endphp
                                <label class="option-pill" for="{{ $varId }}">
                                    <input
                                        type="radio"
                                        id="{{ $varId }}"
                                        name="variant_option"
                                        value="{{ $variant }}"
                                        required
                                    >
                                    <span>{{ $variant }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="option-validation-msg text-danger small mt-1" hidden role="alert">
                            <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>Please choose {{ implode(' or ', $variantOptions) }}.
                        </div>
                    </div>
                @endif

                <div class="mt-auto pt-2">
                    <button class="btn btn-sm btn-jq w-100 py-2" type="submit">
                        <i class="bi bi-cart-plus-fill" aria-hidden="true"></i> Add to Cart
                    </button>
                </div>
            </form>
        @else
            @if($priceOptions !== [])
                <div class="mb-2">
                    <div class="option-group-label">Pack sizes</div>
                    <div class="option-pills" role="radiogroup" aria-label="Preview pack sizes for {{ $product->product_name }}">
                        @foreach($priceOptions as $optIndex => $opt)
                            @php $optId = $cardUid.'-preview-'.$optIndex; @endphp
                            <label class="option-pill" for="{{ $optId }}">
                                <input
                                    type="radio"
                                    id="{{ $optId }}"
                                    name="{{ $cardUid }}-preview-size"
                                    value="{{ $opt['label'] }}"
                                    data-price-option-input
                                    data-price="{{ number_format($opt['price'], 2, '.', '') }}"
                                    data-unit="{{ $opt['label'] }}"
                                    @checked($optIndex === 0)
                                >
                                <span>{{ $opt['label'] }} <strong>₱{{ number_format($opt['price'], 0) }}</strong></span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($variantOptions !== [])
                <div class="mb-2">
                    <div class="option-group-label">Available in</div>
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($variantOptions as $variant)
                            <span class="badge bg-light text-dark border fw-semibold">{{ $variant }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($role === null)
                <div class="mt-auto pt-2">
                    <a class="btn btn-sm btn-jq w-100 py-2" href="{{ route('login', ['redirect' => route('products.show', $product)]) }}">
                        <i class="bi bi-cart-plus-fill" aria-hidden="true"></i> Add to Cart
                        <span class="visually-hidden">(log in required)</span>
                    </a>
                </div>
            @endif
        @endif
    </div>
</div>
