@extends('layouts.admin')
@section('title', 'Menu')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <p class="text-danger fw-semibold small mb-1"><i class="bi bi-journal-richtext" aria-hidden="true"></i> Store catalog</p>
        <h1 class="h3 mb-1">Menu</h1>
        <p class="text-muted mb-0">Manage individually sold products and catering packages in one place.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a class="btn btn-outline-secondary" href="{{ route('menu.index', ['tab' => $type === 'packages' ? 'packages' : 'lumpias']) }}" target="_blank" rel="noopener">
            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> View Storefront
        </a>
        <button class="btn btn-outline-dark" type="button" data-bs-toggle="collapse" data-bs-target="#menuCsvImport" aria-expanded="{{ session('import_report') ? 'true' : 'false' }}" aria-controls="menuCsvImport">
            <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i> Import CSV
        </button>
        <div class="btn-group" role="group" aria-label="Add menu item">
            <a class="btn btn-outline-dark" href="{{ route('admin.products.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Product</a>
            <a class="btn btn-jq" href="{{ route('admin.packages.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i> Package</a>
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

<div class="row g-3 mb-4">
    <div class="col-sm-6">
        <a class="card text-decoration-none h-100 {{ $type === 'products' ? 'border-danger shadow-sm' : '' }}" href="{{ route('admin.menu.index', ['type' => 'products']) }}">
            <div class="card-body d-flex align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="rounded-circle bg-danger-subtle text-danger d-inline-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="bi bi-bag fs-4" aria-hidden="true"></i></span>
                    <div>
                        <div class="h4 mb-0 text-dark">{{ $productCount }}</div>
                        <div class="text-muted small">Products ({{ $activeProductCount }} active)</div>
                    </div>
                </div>
                @if($lowStockCount > 0)
                    <span class="badge text-bg-warning">{{ $lowStockCount }} low/out of stock</span>
                @endif
            </div>
        </a>
    </div>
    <div class="col-sm-6">
        <a class="card text-decoration-none h-100 {{ $type === 'packages' ? 'border-danger shadow-sm' : '' }}" href="{{ route('admin.menu.index', ['type' => 'packages']) }}">
            <div class="card-body d-flex align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="rounded-circle bg-warning-subtle text-warning-emphasis d-inline-flex align-items-center justify-content-center" style="width:48px;height:48px"><i class="bi bi-box-seam fs-4" aria-hidden="true"></i></span>
                    <div>
                        <div class="h4 mb-0 text-dark">{{ $packageCount }}</div>
                        <div class="text-muted small">Catering packages ({{ $activePackageCount }} active)</div>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

@if($type !== 'categories')
<div class="card mb-4"><div class="card-body">
    <form class="row g-3 align-items-end" method="GET" action="{{ route('admin.menu.index') }}">
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="col-md-4">
            <label class="form-label" for="search">Search {{ $type }}</label>
            <input class="form-control" id="search" name="search" value="{{ $search }}" placeholder="{{ $type === 'packages' ? 'Name, group, or dish (e.g. Beef Broccoli)' : 'Name, description, or category' }}">
        </div>

        @if($type === 'products')
            <div class="col-md-3">
                <label class="form-label" for="category_id">Category</label>
                <select class="form-select" id="category_id" name="category_id">
                    <option value="">All categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->category_id }}" @selected($categoryId === $category->category_id)>{{ $category->category_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="stock">Stock</label>
                <select class="form-select" id="stock" name="stock">
                    <option value="">All stock</option>
                    <option value="low" @selected($stock === 'low')>Low (1–10)</option>
                    <option value="out" @selected($stock === 'out')>Out of stock (0)</option>
                </select>
            </div>
        @else
            <div class="col-md-3">
                <label class="form-label" for="package_group">Package Group</label>
                <select class="form-select" id="package_group" name="package_group">
                    <option value="">All groups</option>
                    @foreach($packageGroups as $group)
                        <option value="{{ $group }}" @selected($packageGroup === $group)>{{ $group }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="pricing_type">Pricing Type</label>
                <select class="form-select" id="pricing_type" name="pricing_type">
                    <option value="">All types</option>
                    <option value="Fixed" @selected($pricingType === 'Fixed')>Fixed</option>
                    <option value="Per Pax" @selected($pricingType === 'Per Pax')>Per Pax</option>
                </select>
            </div>
        @endif

        <div class="col-md-2">
            <label class="form-label" for="availability">Availability</label>
            <select class="form-select" id="availability" name="availability">
                <option value="">All statuses</option>
                <option value="active" @selected($availability === 'active')>Active</option>
                <option value="inactive" @selected($availability === 'inactive')>Deactivated</option>
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button class="btn btn-jq">Filter</button>
        </div>
    </form>
    @if($search !== '' || $availability || $categoryId || $stock || $packageGroup !== '' || $pricingType)
        <div class="mt-2">
            <a class="small text-decoration-none text-danger" href="{{ route('admin.menu.index', ['type' => $type]) }}">
                <i class="bi bi-x-circle" aria-hidden="true"></i> Clear filters
            </a>
        </div>
    @endif
</div></div>
@endif

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><a class="nav-link {{ $type === 'products' ? 'active' : '' }}" href="{{ route('admin.menu.index', ['type' => 'products']) }}">Products ({{ $productCount }})</a></li>
    <li class="nav-item"><a class="nav-link {{ $type === 'packages' ? 'active' : '' }}" href="{{ route('admin.menu.index', ['type' => 'packages']) }}">Packages ({{ $packageCount }})</a></li>
    <li class="nav-item"><a class="nav-link {{ $type === 'categories' ? 'active' : '' }}" href="{{ route('admin.menu.index', ['type' => 'categories']) }}">Categories ({{ $categories->count() }})</a></li>
</ul>

@if($type === 'categories')
    <div class="card mb-4">
        <div class="card-body">
            <h2 class="h6 fw-bold mb-3">Add Menu Category</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label class="form-label" for="category_name">Category Name <span class="text-danger">*</span></label>
                    <input id="category_name" name="category_name" class="form-control" maxlength="60" value="{{ old('category_name') }}" placeholder="e.g. Lumpia" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="category_description">Description <span class="text-muted fw-normal">(optional)</span></label>
                    <input id="category_description" name="description" class="form-control" maxlength="255" value="{{ old('description') }}" placeholder="Short note about this menu category">
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-jq" type="submit"><i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Add</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Category Name &amp; Description</th>
                        <th class="text-center">Products</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td>
                                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="row g-2 align-items-center">
                                    @csrf @method('PUT')
                                    <div class="col-md-4">
                                        <input name="category_name" class="form-control form-control-sm fw-semibold" maxlength="60" value="{{ $category->category_name }}" aria-label="Category name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <input name="description" class="form-control form-control-sm" maxlength="255" value="{{ $category->description }}" placeholder="Description (optional)" aria-label="Category description">
                                    </div>
                                    <div class="col-md-2 d-grid">
                                        <button class="btn btn-sm btn-outline-dark" type="submit">Save</button>
                                    </div>
                                </form>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border">{{ $category->products_count }}</span>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete category {{ $category->category_name }}?" data-confirm-label="Yes, delete">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" type="submit" @disabled($category->products_count > 0) title="{{ $category->products_count > 0 ? 'Remove or reassign products first' : 'Delete category' }}">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-4">No categories yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@elseif($type === 'products')
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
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
                    <img src="{{ $product->image_url }}" alt="" class="rounded-2" style="width:56px;height:42px;object-fit:cover">
                    @unless($product->has_image)
                        <div class="badge-status badge-warning mt-1"><i class="bi bi-camera" aria-hidden="true"></i> No photo</div>
                    @endunless
                </td>
                <td>
                    <div class="fw-semibold">{{ $product->product_name }}</div>
                    <div class="small text-muted">{{ $product->unit }} · {{ $product->lead_time_days }}d lead time</div>
                </td>
                <td>{{ $product->category?->category_name ?? '—' }}</td>
                <td>₱{{ number_format($product->unit_price, 2) }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.products.stock', $product) }}" class="d-inline-flex align-items-center gap-1">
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
                        <button class="btn btn-sm {{ $product->is_available ? 'btn-outline-danger' : 'btn-outline-success' }}">
                            {{ $product->is_available ? 'Deactivate' : 'Activate' }}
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
    <div class="mt-4">{{ $products->links() }}</div>
@else
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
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
                    <img src="{{ $package->image_url }}" alt="" class="rounded-2" style="width:56px;height:42px;object-fit:cover">
                    @unless($package->has_image)
                        <div class="badge-status badge-warning mt-1"><i class="bi bi-camera" aria-hidden="true"></i> No photo</div>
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
                        <button class="btn btn-sm {{ $package->is_available ? 'btn-outline-danger' : 'btn-outline-success' }}">
                            {{ $package->is_available ? 'Deactivate' : 'Activate' }}
                        </button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No packages found.</td></tr>
        @endforelse
        </tbody>
    </table></div></div>
    <div class="mt-4">{{ $packages->links() }}</div>
@endif
@endsection
