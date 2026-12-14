@php
    $perPax = $package->pricing_type === 'Per Pax';
    $shortName = $package->package_group && str_starts_with($package->package_name, $package->package_group.' - ')
        ? substr($package->package_name, strlen($package->package_group) + 3)
        : $package->package_name;
    $isSelected = ($selected?->package_id ?? null) === $package->package_id;
    $paxBadge = match (true) {
        $package->min_pax && $package->max_pax => "{$package->min_pax}–{$package->max_pax} pax",
        (bool) $package->min_pax => "Min. {$package->min_pax} pax",
        (bool) $package->max_pax => "Up to {$package->max_pax} pax",
        default => null,
    };
@endphp
<div class="card h-100 card-hover pkg-card {{ $isSelected ? 'border-warning border-2 shadow' : '' }}">
    @if($package->has_image)
        <div class="image-container-overflow bg-light">
            <img class="product-image package-image" src="{{ $package->image_url }}" data-fallback="{{ asset('images/placeholder-product.svg') }}" alt="{{ $package->package_name }}" loading="lazy" width="600" height="450">
        </div>
    @endif
    <div class="card-body p-4 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
            <div>
                <h3 class="h5 fw-bold mb-0">{{ $shortName }}</h3>
                @if($package->event_type && strcasecmp(trim($package->event_type), 'Any') !== 0)
                    <div class="small text-muted mt-1"><i class="bi bi-stars text-warning me-1" aria-hidden="true"></i>{{ $package->event_type }}</div>
                @endif
            </div>
            @if($paxBadge)
                <span class="badge text-bg-light border flex-shrink-0">
                    <i class="bi bi-people-fill text-danger me-1" aria-hidden="true"></i>{{ $paxBadge }}
                </span>
            @endif
        </div>

        @if($package->description)
            <p class="small text-muted mb-3">{{ $package->description }}</p>
        @endif

        @if($package->items->isNotEmpty())
            <div class="small fw-semibold text-uppercase tracking-wider text-muted mb-1" style="font-size: 0.72rem;">Inclusions</div>
            <ul class="pkg-items list-unstyled mb-3">
                @foreach($package->items as $item)
                    <li><i class="bi bi-check2 text-success" aria-hidden="true"></i>
                        <span>@if($item->quantity && $item->quantity !== '1')<strong>{{ $item->quantity }}</strong> @endif{{ $item->item_description }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        @if($package->freebie)
            <div class="small mb-3 p-2 rounded bg-success-subtle text-success-emphasis">
                <i class="bi bi-gift-fill me-1" aria-hidden="true"></i><strong>Freebie:</strong> {{ $package->freebie }}
            </div>
        @endif

        <div class="mt-auto pt-3 border-top">
            @if($perPax)
                <dl class="pkg-prices mb-2">
                    <div><dt>Solo</dt><dd>₱{{ number_format($package->price, 0) }}</dd></div>
                    @if($package->price_with_water)<div><dt>+ Water</dt><dd>₱{{ number_format($package->price_with_water, 0) }}</dd></div>@endif
                    @if($package->price_with_softdrinks)<div><dt>+ Softdrinks</dt><dd>₱{{ number_format($package->price_with_softdrinks, 0) }}</dd></div>@endif
                </dl>
                <p class="small text-muted mb-3">Price per person &middot; 50% down payment required</p>
            @else
                <div class="d-flex justify-content-between align-items-baseline mb-3">
                    <div>
                        <span class="small text-muted d-block">Package price</span>
                        <span class="fs-4 fw-extrabold text-danger">₱{{ number_format($package->price, 2) }}</span>
                    </div>
                    <span class="small text-muted text-end">50% DP: <strong>₱{{ number_format((float) $package->price * 0.5, 2) }}</strong></span>
                </div>
            @endif

            @if($role === null)
                <a class="btn btn-jq w-100" href="{{ route('login') }}">Log in to book</a>
            @elseif($role === 'Customer')
                <a class="btn {{ $isSelected ? 'btn-jq-dark' : 'btn-jq' }} w-100" href="{{ route('menu.index', ['tab' => $tab, 'package' => $package->package_id]) }}#booking">
                    <i class="bi {{ $isSelected ? 'bi-check2-circle' : 'bi-calendar-plus' }}" aria-hidden="true"></i>
                    {{ $isSelected ? 'Selected — Go to booking form' : 'Book this package' }}
                </a>
            @endif
        </div>
    </div>
</div>
