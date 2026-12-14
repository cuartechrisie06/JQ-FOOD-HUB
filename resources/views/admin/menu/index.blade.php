@extends('layouts.admin')
@section('title', 'Menu')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <p class="text-danger fw-semibold small mb-1"><i class="bi bi-journal-richtext" aria-hidden="true"></i> Store catalog</p>
        <h1 class="h3 mb-1">Menu</h1>
        <p class="text-muted mb-0">Manage individually sold products and catering packages in one place.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2 admin-header-actions">
        <a class="btn btn-sm btn-outline-secondary flex-grow-1 flex-sm-grow-0" href="{{ route('menu.index', ['tab' => $tab === 'lumpia' ? 'lumpias' : $tab]) }}" target="_blank" rel="noopener">
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Storefront
        </a>
        <button class="btn btn-sm btn-outline-dark flex-grow-1 flex-sm-grow-0" type="button" data-bs-toggle="collapse" data-bs-target="#menuCsvImport" aria-expanded="{{ session('import_report') ? 'true' : 'false' }}" aria-controls="menuCsvImport">
            <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Import CSV
        </button>
        <div class="dropdown flex-grow-1 flex-sm-grow-0">
            <button class="btn btn-sm btn-jq dropdown-toggle w-100" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Add Menu Item
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-1">
                <li>
                    <a class="dropdown-item py-2" href="{{ route('admin.products.create') }}">
                        <div class="fw-semibold text-dark"><i class="bi bi-bag-heart text-danger me-2" aria-hidden="true"></i>Lumpia / Individual Item</div>
                        <div class="small text-muted ps-4">Sold per pack or piece</div>
                    </a>
                </li>
                <li><hr class="dropdown-divider my-1"></li>
                <li>
                    <a class="dropdown-item py-2" href="{{ route('admin.packages.create') }}">
                        <div class="fw-semibold text-dark"><i class="bi bi-box-seam text-warning-emphasis me-2" aria-hidden="true"></i>Catering / Meal Package</div>
                        <div class="small text-muted ps-4">Food Packages, Budget Meals, Snacks, Buffet</div>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>

<div class="collapse {{ session('import_report') ? 'show' : '' }} mb-4" id="menuCsvImport">
    <div class="card border-dark-subtle">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h6 mb-0">Bulk Import Products via CSV</h2>
                <a class="btn btn-sm btn-outline-dark" href="{{ route('products.import.template') }}">
                    <i class="bi bi-download" aria-hidden="true"></i> Download Template
                </a>
            </div>
            <form method="POST" action="{{ route('products.import') }}" enctype="multipart/form-data" class="row g-2 align-items-end" data-once>
                @csrf
                <div class="col-md-9">
                    <label class="form-label small text-muted mb-1" for="csv_file">Upload CSV file</label>
                    <input id="csv_file" class="form-control" type="file" name="csv_file" accept=".csv,text/csv" required>
                </div>
                <div class="col-md-3 d-grid">
                    <button class="btn btn-jq">Import Products</button>
                </div>
            </form>
            @if(session('import_report'))
                <hr>
                <h3 class="h6">Import Report</h3>
                <ul class="small mb-0">
                    @foreach(session('import_report') as $result)
                        <li>Row {{ $result['row'] }}: <strong>{{ ucfirst($result['status']) }}</strong> - {{ $result['message'] }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>

<nav class="menu-tabs mb-4" aria-label="Menu categories">
    <ul class="menu-tabs-list list-unstyled" role="list">
        @foreach($tabs as $slug => $meta)
            <li>
                <a class="menu-tab {{ $tab === $slug ? 'active' : '' }}" href="{{ route('admin.menu.index', ['tab' => $slug]) }}" @if($tab === $slug) aria-current="page" @endif>
                    <i class="bi {{ $meta['icon'] }}" aria-hidden="true"></i>
                    <span>{{ $meta['label'] }}</span>
                    <span class="menu-tab-count">{{ $tabCounts[$slug] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>

<div class="card mb-4"><div class="card-body">
    <form class="row g-3 align-items-end" method="GET" action="{{ route('admin.menu.index') }}">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="col-md-{{ $type === 'products' ? '5' : '4' }}">
            <label class="form-label" for="search">Search {{ strtolower($tabs[$tab]['label']) }}</label>
            <input class="form-control" id="search" name="search" value="{{ $search }}" placeholder="{{ $type === 'packages' ? 'Name, group, or dish...' : 'Name or description' }}">
        </div>

        @if($type === 'products')
            <div class="col-sm-6 col-md-3">
                <label class="form-label" for="stock">Stock</label>
                <select class="form-select" id="stock" name="stock">
                    <option value="">All stock</option>
                    <option value="low" @selected($stock === 'low')>Low (1–10)</option>
                    <option value="out" @selected($stock === 'out')>Out of stock (0)</option>
                </select>
            </div>
        @else
            <div class="col-sm-6 col-md-4">
                <label class="form-label" for="pricing_type">Pricing Type</label>
                <select class="form-select" id="pricing_type" name="pricing_type">
                    <option value="">All types</option>
                    <option value="Fixed" @selected($pricingType === 'Fixed')>Fixed</option>
                    <option value="Per Pax" @selected($pricingType === 'Per Pax')>Per Pax</option>
                </select>
            </div>
        @endif

        <div class="col-sm-6 col-md-2">
            <label class="form-label" for="availability">Availability</label>
            <select class="form-select" id="availability" name="availability">
                <option value="">All statuses</option>
                <option value="active" @selected($availability === 'active')>Active</option>
                <option value="inactive" @selected($availability === 'inactive')>Deactivated</option>
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button class="btn btn-jq">Filter</button>
        </div>
    </form>
    @if($search !== '' || $availability || $categoryId || $stock || $packageGroup !== '' || $pricingType)
        <div class="mt-2">
            <a class="small text-decoration-none text-danger" href="{{ route('admin.menu.index', ['tab' => $tab]) }}">
                <i class="bi bi-x-circle" aria-hidden="true"></i> Clear filters
            </a>
        </div>
    @endif
</div></div>

@if($type === 'products')
    <div class="card overflow-hidden">
        <div class="d-md-none">
            @forelse($products as $product)
                <div class="mobile-admin-card">
                    <div class="d-flex gap-3 align-items-start mb-2">
                        <img src="{{ $product->image_url }}" alt="" class="rounded-2 border flex-shrink-0" style="width:64px;height:48px;object-fit:cover">
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-bold text-dark">{{ $product->product_name }}</div>
                                <span class="badge-status {{ $product->is_available ? 'badge-success' : 'badge-secondary' }}">
                                    {{ $product->is_available ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <div class="small text-muted">
                                {{ $product->category?->category_name ?? '—' }} &middot; {{ $product->lead_time_days }}d lead
                                @if($product->hasVariantOptions())
                                    &middot; {{ implode(' / ', $product->normalizedVariantOptions()) }}
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="small mb-2">
                        @if($product->hasPriceOptions())
                            @foreach($product->normalizedPriceOptions() as $opt)
                                <span class="badge bg-light text-dark border me-1 mb-1">{{ $opt['label'] }}: ₱{{ number_format($opt['price'], 2) }}</span>
                            @endforeach
                        @else
                            <span class="fw-bold text-danger">₱{{ number_format($product->unit_price, 2) }}</span>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('admin.products.stock', $product) }}" class="d-flex align-items-center gap-2 mb-3" data-once>
                        @csrf @method('PATCH')
                        <label class="small text-muted mb-0" for="mobile-stock-{{ $product->product_id }}">Stock:</label>
                        <input id="mobile-stock-{{ $product->product_id }}" type="number" name="stock_qty" min="0" max="99999" value="{{ $product->stock_qty }}" class="form-control form-control-sm text-center" style="width: 84px;" required>
                        <button class="btn btn-sm btn-outline-dark" type="submit">Save</button>
                        @if($product->stock_qty <= 0)
                            <span class="badge text-bg-danger">Out</span>
                        @elseif($product->stock_qty <= 10)
                            <span class="badge text-bg-warning">Low</span>
                        @endif
                    </form>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-outline-dark flex-grow-1" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                        <form class="flex-grow-1" method="POST" action="{{ route('products.toggle', $product) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm w-100 {{ $product->is_available ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                {{ $product->is_available ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Permanently delete '{{ $product->product_name }}'? This cannot be undone." data-confirm-label="Yes, delete" data-once>
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $product->product_name }}">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-5 px-3">No products found.</div>
            @endforelse
        </div>
        <div class="table-responsive d-none d-md-block"><table class="table align-middle mb-0">
        <thead>
            <tr>
                <th>Photo</th>
                <th>Product</th>
                <th>Category</th>
                <th>Price</th>
                <th>Stock</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($products as $product)
            <tr>
                <td>
                    <img src="{{ $product->image_url }}" alt="" class="rounded-2 border d-block" style="width:56px;height:42px;object-fit:cover">
                    @unless($product->has_image)
                        <div class="text-muted mt-1" style="font-size: 0.7rem;">No photo</div>
                    @endunless
                </td>
                <td>
                    <div class="fw-semibold">{{ $product->product_name }}</div>
                    <div class="small text-muted">
                        {{ $product->unit }} · {{ $product->lead_time_days }}d lead time
                        @if($product->hasVariantOptions())
                            · <span class="text-dark fw-semibold">{{ implode(' / ', $product->normalizedVariantOptions()) }}</span>
                        @endif
                    </div>
                </td>
                <td>{{ $product->category?->category_name ?? '—' }}</td>
                <td>
                    @if($product->hasPriceOptions())
                        @foreach($product->normalizedPriceOptions() as $opt)
                            <div class="small text-nowrap"><strong>{{ $opt['label'] }}:</strong> ₱{{ number_format($opt['price'], 2) }}</div>
                        @endforeach
                    @else
                        ₱{{ number_format($product->unit_price, 2) }}
                    @endif
                </td>
                <td>
                    <form method="POST" action="{{ route('admin.products.stock', $product) }}" class="d-inline-flex align-items-center gap-1" data-once>
                        @csrf @method('PATCH')
                        <input type="number" name="stock_qty" min="0" max="99999" value="{{ $product->stock_qty }}" class="form-control form-control-sm text-center" style="width: 72px;" aria-label="Stock for {{ $product->product_name }}" required>
                        <button class="btn btn-sm btn-outline-dark" type="submit" title="Update stock">Save</button>
                    </form>
                    @if($product->stock_qty <= 0)
                        <div class="mt-1"><span class="badge text-bg-danger">Out (0)</span></div>
                    @elseif($product->stock_qty <= 10)
                        <div class="mt-1"><span class="badge text-bg-warning">Low</span></div>
                    @endif
                </td>
                <td>
                    <span class="badge-status {{ $product->is_available ? 'badge-success' : 'badge-secondary' }}">
                        {{ $product->is_available ? 'Active' : 'Deactivated' }}
                    </span>
                </td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                    <form class="d-inline" method="POST" action="{{ route('products.toggle', $product) }}">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm {{ $product->is_available ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                            {{ $product->is_available ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                    <form class="d-inline" method="POST" action="{{ route('admin.products.destroy', $product) }}" data-confirm="Permanently delete '{{ $product->product_name }}'? This cannot be undone." data-confirm-label="Yes, delete" data-once>
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $product->product_name }}">
                            <i class="bi bi-trash" aria-hidden="true"></i> Delete
                        </button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center text-muted py-5">
                    <div class="mb-2 fw-semibold text-dark">No products found.</div>
                    @if($productCount === 0)
                        <div class="small mb-3">Add your first product manually or bulk import from CSV to populate the storefront.</div>
                        <div class="d-inline-flex gap-2">
                            <a class="btn btn-sm btn-jq" href="{{ route('admin.products.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Add Product</a>
                            <button class="btn btn-sm btn-outline-dark" type="button" data-bs-toggle="collapse" data-bs-target="#menuCsvImport"><i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Import CSV</button>
                        </div>
                    @endif
                </td>
            </tr>
        @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-4 d-flex justify-content-center">{{ $products->links() }}</div>
@else
    <div class="card overflow-hidden">
        <div class="d-md-none">
            @forelse($packages as $package)
                <div class="mobile-admin-card">
                    <div class="d-flex gap-3 align-items-start mb-2">
                        <img src="{{ $package->image_url }}" alt="" class="rounded-2 border flex-shrink-0" style="width:64px;height:48px;object-fit:cover">
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-bold text-dark">{{ $package->package_name }}</div>
                                <span class="badge-status {{ $package->is_available ? 'badge-success' : 'badge-secondary' }}">
                                    {{ $package->is_available ? 'Active' : 'Inactive' }}
                                </span>
                            </div>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <span class="badge {{ $package->isPerPax() ? 'text-bg-info' : 'text-bg-secondary' }}">{{ $package->pricing_type }}</span>
                                <span class="badge text-bg-light border">{{ $package->items_count }} items</span>
                                @if($package->freebie)
                                    <span class="badge text-bg-warning"><i class="bi bi-gift" aria-hidden="true"></i> {{ $package->freebie }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center bg-light rounded-3 px-3 py-2 mb-3 small">
                        <span class="text-muted">{{ $package->event_type }}</span>
                        <span class="fw-bold text-danger">₱{{ number_format($package->price, 2) }}@if($package->isPerPax())<span class="fw-normal text-muted">/pax</span>@endif</span>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-sm btn-outline-dark flex-grow-1" href="{{ route('admin.packages.edit', $package) }}">Edit</a>
                        <form class="flex-grow-1" method="POST" action="{{ route('packages.toggle', $package) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm w-100 {{ $package->is_available ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                {{ $package->is_available ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" data-confirm="Permanently delete '{{ $package->package_name }}'? This cannot be undone." data-confirm-label="Yes, delete" data-once>
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $package->package_name }}">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-4 px-3">No packages found.</div>
            @endforelse
        </div>
        <div class="table-responsive d-none d-md-block"><table class="table align-middle mb-0">
        <thead>
            <tr>
                <th>Photo</th>
                <th>Package</th>
                <th>Event</th>
                <th>Price</th>
                <th>Inclusions</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
        @forelse($packages as $package)
            <tr>
                <td>
                    <img src="{{ $package->image_url }}" alt="" class="rounded-2 border d-block" style="width:56px;height:42px;object-fit:cover">
                    @unless($package->has_image)
                        <div class="text-muted mt-1" style="font-size: 0.7rem;">No photo</div>
                    @endunless
                </td>
                <td>
                    <div class="fw-semibold">{{ $package->package_name }}</div>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                        @if($package->package_group)
                            <span class="badge text-bg-light border">{{ $package->package_group }}</span>
                        @endif
                        <span class="badge {{ $package->isPerPax() ? 'text-bg-info' : 'text-bg-secondary' }}">{{ $package->pricing_type }}</span>
                        @if($package->freebie)
                            <span class="badge text-bg-warning"><i class="bi bi-gift" aria-hidden="true"></i> {{ $package->freebie }}</span>
                        @endif
                    </div>
                </td>
                <td>{{ $package->event_type }}</td>
                <td>
                    @if($package->isPerPax())
                        <div class="fw-semibold">₱{{ number_format($package->price, 2) }} <span class="small fw-normal text-muted">/pax</span></div>
                        @if($package->price_with_water || $package->price_with_softdrinks)
                            <div class="small text-muted">
                                @if($package->price_with_water)Water: ₱{{ number_format($package->price_with_water, 2) }}@endif
                                @if($package->price_with_water && $package->price_with_softdrinks) · @endif
                                @if($package->price_with_softdrinks)Softdrinks: ₱{{ number_format($package->price_with_softdrinks, 2) }}@endif
                            </div>
                        @endif
                    @else
                        <div class="fw-semibold">₱{{ number_format($package->price, 2) }}</div>
                    @endif
                </td>
                <td>{{ $package->items_count }}</td>
                <td>
                    <span class="badge-status {{ $package->is_available ? 'badge-success' : 'badge-secondary' }}">
                        {{ $package->is_available ? 'Active' : 'Deactivated' }}
                    </span>
                </td>
                <td class="text-end text-nowrap">
                    <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.packages.edit', $package) }}">Edit</a>
                    <form class="d-inline" method="POST" action="{{ route('packages.toggle', $package) }}">
                        @csrf @method('PATCH')
                        <button class="btn btn-sm {{ $package->is_available ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                            {{ $package->is_available ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                    <form class="d-inline" method="POST" action="{{ route('admin.packages.destroy', $package) }}" data-confirm="Permanently delete '{{ $package->package_name }}'? This cannot be undone." data-confirm-label="Yes, delete" data-once>
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Delete {{ $package->package_name }}">
                            <i class="bi bi-trash" aria-hidden="true"></i> Delete
                        </button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No packages found.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-4 d-flex justify-content-center">{{ $packages->links() }}</div>
@endif
@endsection
