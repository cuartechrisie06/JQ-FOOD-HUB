@extends('layouts.public')
@section('title', $product->product_name . ' - JQ Food Hub')
@section('meta_description', Str::limit($product->description ?: 'Freshly prepared '.$product->product_name.' from JQ Food Hub in Tagum City.', 155))
@section('content')
@php
    $role = auth()->check() ? auth()->user()->role->role_name : null;
    $inStock = $product->is_available && $product->stock_qty > 0;
    $priceOptions = $product->normalizedPriceOptions();
    $variantOptions = $product->normalizedVariantOptions();
    $selectedPriceOption = old('price_option', $priceOptions[0]['label'] ?? null);
    $activePriceEntry = $product->findPriceOption($selectedPriceOption) ?? ($priceOptions[0] ?? null);
    $displayPrice = $activePriceEntry ? $activePriceEntry['price'] : (float) $product->unit_price;
    $displayUnit = $activePriceEntry ? $activePriceEntry['label'] : $product->unit;
    $selectedVariant = old('variant_option');
    $productDesc = $product->description && strcasecmp(trim($product->description), trim($product->product_name)) !== 0
        ? $product->description
        : 'Freshly prepared and packaged in our Mankilam kitchen to guarantee great taste and quality.';
@endphp

<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb py-2 px-3 bg-white rounded-3 border small mb-0">
        <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none text-muted">Home</a></li>
        <li class="breadcrumb-item"><a href="{{ route('menu.index', ['tab' => 'lumpias']) }}" class="text-decoration-none text-muted">Menu</a></li>
        <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">{{ $product->product_name }}</li>
    </ol>
</nav>

@if($errors->has('cart'))
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i> {{ $errors->first('cart') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card p-3 p-md-5 mb-5" data-product-options-scope>
    <div class="row g-4 align-items-center">
        <div class="col-md-5">
            <div class="rounded-4 overflow-hidden border position-relative bg-light">
                <img class="w-100" style="aspect-ratio:4/3;object-fit:cover" src="{{ $product->image_url }}" data-fallback="{{ asset('images/placeholder-product.svg') }}" alt="{{ $product->product_name }}" width="600" height="450">
                <div class="position-absolute top-0 end-0 m-3">
                    @if($inStock)
                        <span class="badge-status badge-success shadow"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> In Stock</span>
                    @else
                        <span class="badge-status badge-secondary shadow"><i class="bi bi-x-circle-fill" aria-hidden="true"></i> Out of Stock</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="ps-md-3">
                <h1 class="h2 fw-extrabold mb-2">{{ $product->product_name }}</h1>

                <div class="d-flex align-items-baseline gap-2 mb-3">
                    <span class="display-6 fw-extrabold text-danger" data-option-price>₱{{ number_format($displayPrice, 2) }}</span>
                    <span class="text-muted fs-6">/ <span data-option-unit>{{ $displayUnit }}</span></span>
                </div>

                <p class="text-secondary mb-4">{{ $productDesc }}</p>

                <div class="row g-2 mb-4">
                    <div class="col-sm-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="text-muted small"><i class="bi bi-box-seam me-1" aria-hidden="true"></i> Sold per</div>
                            <div class="fw-bold" data-option-unit-detail>{{ ucfirst($displayUnit) }}</div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="text-muted small"><i class="bi bi-clock-history me-1" aria-hidden="true"></i> Preparation time</div>
                            <div class="fw-bold">{{ $product->lead_time_days }} day(s) advance notice</div>
                        </div>
                    </div>
                </div>

                @if(! $inStock)
                    @if($priceOptions !== [] || $variantOptions !== [])
                        <div class="mb-3 small text-muted">
                            @foreach($priceOptions as $opt)
                                <span class="badge bg-light text-dark border me-1">{{ $opt['label'] }} · ₱{{ number_format($opt['price'], 2) }}</span>
                            @endforeach
                            @if($variantOptions !== [])
                                <div class="mt-2">Choices: <strong>{{ implode(' / ', $variantOptions) }}</strong></div>
                            @endif
                        </div>
                    @endif
                    <button class="btn btn-secondary btn-lg" type="button" disabled>
                        <i class="bi bi-slash-circle me-1" aria-hidden="true"></i> Currently Unavailable
                    </button>
                @elseif($role === 'Customer')
                    <form method="POST" action="{{ route('cart.store', $product) }}" data-once data-option-validate>
                        @csrf

                        @if($priceOptions !== [])
                            <div class="mb-3">
                                <div class="form-label small fw-bold mb-2">Select Pack Size <span class="text-danger">*</span></div>
                                <div class="option-pills option-pills-lg" role="radiogroup" aria-label="Select pack size">
                                    @foreach($priceOptions as $optIndex => $opt)
                                        @php $optId = 'show-size-'.$optIndex; @endphp
                                        <label class="option-pill option-pill-lg" for="{{ $optId }}">
                                            <input
                                                type="radio"
                                                id="{{ $optId }}"
                                                name="price_option"
                                                value="{{ $opt['label'] }}"
                                                data-price-option-input
                                                data-price="{{ number_format($opt['price'], 2, '.', '') }}"
                                                data-unit="{{ $opt['label'] }}"
                                                @checked($selectedPriceOption === $opt['label'])
                                                required
                                            >
                                            <span>{{ $opt['label'] }} <strong>₱{{ number_format($opt['price'], 2) }}</strong></span>
                                        </label>
                                    @endforeach
                                </div>
                                @error('price_option')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        @endif

                        @if($variantOptions !== [])
                            <div class="mb-3" data-required-option-group>
                                <div class="form-label small fw-bold mb-2">Choose Filling <span class="text-danger">*</span></div>
                                <div class="option-pills option-pills-lg" role="radiogroup" aria-label="Choose filling">
                                    @foreach($variantOptions as $varIndex => $variant)
                                        @php $varId = 'show-variant-'.$varIndex; @endphp
                                        <label class="option-pill option-pill-lg" for="{{ $varId }}">
                                            <input
                                                type="radio"
                                                id="{{ $varId }}"
                                                name="variant_option"
                                                value="{{ $variant }}"
                                                @checked($selectedVariant === $variant)
                                                required
                                            >
                                            <span>{{ $variant }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="option-validation-msg text-danger small mt-1" hidden role="alert">
                                    <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>Please choose {{ implode(' or ', $variantOptions) }}.
                                </div>
                                @error('variant_option')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        @endif

                        <div class="d-flex flex-wrap gap-3 align-items-end">
                            <div>
                                <label class="form-label small fw-bold" for="quantity">Quantity</label>
                                <div>@include('partials.qty-stepper', ['id' => 'quantity', 'value' => old('quantity', 1), 'max' => max(1, (int) $product->stock_qty), 'large' => true])</div>
                            </div>
                            <button class="btn btn-jq btn-lg px-4 flex-grow-1" type="submit">
                                <i class="bi bi-cart-plus-fill" aria-hidden="true"></i> Add to Cart
                            </button>
                        </div>
                    </form>
                @else
                    @if($priceOptions !== [])
                        <div class="mb-3">
                            <div class="form-label small fw-bold mb-2">Pack Sizes</div>
                            <div class="option-pills option-pills-lg" role="radiogroup" aria-label="Preview pack sizes">
                                @foreach($priceOptions as $optIndex => $opt)
                                    @php $optId = 'show-preview-size-'.$optIndex; @endphp
                                    <label class="option-pill option-pill-lg" for="{{ $optId }}">
                                        <input
                                            type="radio"
                                            id="{{ $optId }}"
                                            name="preview_price_option"
                                            value="{{ $opt['label'] }}"
                                            data-price-option-input
                                            data-price="{{ number_format($opt['price'], 2, '.', '') }}"
                                            data-unit="{{ $opt['label'] }}"
                                            @checked($optIndex === 0)
                                        >
                                        <span>{{ $opt['label'] }} <strong>₱{{ number_format($opt['price'], 2) }}</strong></span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($variantOptions !== [])
                        <div class="mb-4">
                            <div class="form-label small fw-bold mb-2">Available Choices</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($variantOptions as $variant)
                                    <span class="badge bg-light text-dark border px-3 py-2 fs-6 fw-semibold">{{ $variant }}</span>
                                @endforeach
                            </div>
                            @if($role === null)
                                <div class="form-text mt-2">Sign in to choose {{ implode(' or ', $variantOptions) }} and add to your cart.</div>
                            @endif
                        </div>
                    @endif

                    @if($role === null)
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <a class="btn btn-jq btn-lg px-4" href="{{ route('login', ['redirect' => route('products.show', $product)]) }}">
                                <i class="bi bi-cart-plus-fill" aria-hidden="true"></i> Add to Cart
                            </a>
                            <span class="text-muted small">New customer? <a href="{{ route('register') }}" class="text-danger fw-semibold">Register here</a></span>
                        </div>
                    @endif
                @endif

                <p class="mt-4 pt-3 border-top text-muted small mb-0">
                    <i class="bi bi-geo-alt text-danger" aria-hidden="true"></i> Made in our Mankilam, Tagum City kitchen &middot; Pickup or local delivery
                </p>
            </div>
        </div>
    </div>
</div>

@endsection
