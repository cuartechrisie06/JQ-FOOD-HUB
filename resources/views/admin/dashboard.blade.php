@extends('layouts.admin')
@section('title', 'Admin Dashboard - JQ Food Hub')
@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Executive Dashboard</h1>
        <p class="text-muted small mb-0">Daily operations overview, verified sales, and pending customer orders.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-jq">
            <i class="bi bi-receipt me-1" aria-hidden="true"></i> Manage All Orders
        </a>
        <a href="{{ route('admin.prep-sheet') }}" class="btn btn-sm btn-outline-dark">
            <i class="bi bi-card-checklist me-1" aria-hidden="true"></i> Daily Prep Sheet
        </a>
    </div>
</div>

<!-- Modern Stat KPI Cards -->
<div class="row g-3 mb-4">
    @php
        $stats = [
            [
                'label' => 'New Orders (Pending)',
                'value' => $newOrders,
                'url' => route('admin.orders.index', ['status' => 'Pending']),
                'icon' => 'bi-hourglass-split',
                'color' => 'bg-warning-subtle text-warning-emphasis',
                'border' => 'border-start border-warning border-4'
            ],
            [
                'label' => 'Pending Payments',
                'value' => $pendingPayments,
                'url' => route('admin.orders.index', ['payment' => 'Pending']),
                'icon' => 'bi-cash-coin',
                'color' => 'bg-danger-subtle text-danger',
                'border' => 'border-start border-danger border-4'
            ],
            [
                'label' => 'Deliveries Today',
                'value' => $deliveriesToday,
                'url' => route('admin.orders.index', ['method' => 'Delivery', 'date' => now()->toDateString()]),
                'icon' => 'bi-truck',
                'color' => 'bg-info-subtle text-primary',
                'border' => 'border-start border-primary border-4'
            ],
            [
                'label' => 'Sales This Month',
                'value' => '₱' . number_format((float) $salesThisMonth, 2),
                'url' => route('admin.reports.index'),
                'icon' => 'bi-graph-up-arrow',
                'color' => 'bg-success-subtle text-success',
                'border' => 'border-start border-success border-4'
            ],
        ];
    @endphp

    @foreach($stats as $stat)
        <div class="col-sm-6 col-xl-3">
            <a class="text-decoration-none" href="{{ $stat['url'] }}">
                <div class="card h-100 card-hover p-3 {{ $stat['border'] }}">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div class="min-w-0">
                            <div class="text-muted small fw-semibold mb-1">{{ $stat['label'] }}</div>
                            <div class="fs-4 fs-md-3 fw-extrabold text-dark lh-sm">{{ $stat['value'] }}</div>
                        </div>
                        <div class="stat-icon {{ $stat['color'] }}">
                            <i class="bi {{ $stat['icon'] }} fs-5 fs-md-4" aria-hidden="true"></i>
                        </div>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6">
        <a class="text-decoration-none" href="{{ route('admin.orders.index', ['tab' => 'catering', 'booking_status' => 'Pending']) }}">
            <div class="card card-hover p-3 d-flex flex-wrap flex-row align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <div class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-calendar2-heart fs-5" aria-hidden="true"></i></div>
                    <div>
                        <div class="text-muted small fw-semibold">Pending Catering Requests</div>
                        <div class="fs-4 fw-extrabold text-dark lh-sm">{{ $pendingCateringBookings }}</div>
                    </div>
                </div>
                <span class="btn btn-sm btn-outline-dark text-nowrap flex-shrink-0 ms-auto">Review <i class="bi bi-chevron-right" aria-hidden="true"></i></span>
            </div>
        </a>
    </div>
    <div class="col-sm-6">
        <a class="text-decoration-none" href="{{ route('admin.reviews.index', ['status' => 'Pending']) }}">
            <div class="card card-hover p-3 d-flex flex-wrap flex-row align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <div class="stat-icon bg-danger-subtle text-danger"><i class="bi bi-chat-left-heart fs-5" aria-hidden="true"></i></div>
                    <div>
                        <div class="text-muted small fw-semibold">Reviews Awaiting Moderation</div>
                        <div class="fs-4 fw-extrabold text-dark lh-sm">{{ $pendingReviews }}</div>
                    </div>
                </div>
                <span class="btn btn-sm btn-outline-dark text-nowrap flex-shrink-0 ms-auto">Moderate <i class="bi bi-chevron-right" aria-hidden="true"></i></span>
            </div>
        </a>
    </div>
</div>

<!-- Sales Analytics Chart -->
<div class="card mb-4">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-wrap align-items-start align-items-sm-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h5 fw-bold text-dark mb-1">Verified Sales — Last 7 Days</h2>
                <div class="small text-muted">Daily completed and confirmed order revenue in Philippine Pesos</div>
            </div>
            <span class="badge bg-light text-secondary border px-3 py-2 small text-nowrap">
                <i class="bi bi-calendar3 me-1" aria-hidden="true"></i> Weekly Trend
            </span>
        </div>
        <div style="position: relative; height: 280px;">
            <canvas id="sales-chart" data-labels="{{ json_encode($chartLabels) }}" data-values="{{ json_encode($chartValues) }}" aria-label="Sales for the last seven days" role="img"></canvas>
        </div>
    </div>
</div>

<!-- Low Stock & Upcoming Events -->
<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
                <h2 class="h6 fw-bold text-dark mb-0"><i class="bi bi-exclamation-triangle-fill text-warning me-1" aria-hidden="true"></i> Low-Stock Alerts</h2>
                <a href="{{ route('admin.menu.index', ['tab' => 'lumpia', 'stock' => 'low']) }}" class="small fw-semibold text-decoration-none">Manage stock &rarr;</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($lowStockProducts as $product)
                    <a href="{{ route('admin.products.edit', $product) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold text-dark">{{ $product->product_name }}</div>
                            <div class="small text-muted">{{ $product->category->category_name ?? 'Product' }}</div>
                        </div>
                        <span class="badge-status {{ $product->stock_qty <= 0 ? 'badge-danger' : 'badge-warning' }}">
                            {{ $product->stock_qty <= 0 ? 'Out of stock' : $product->stock_qty.' left' }}
                        </span>
                    </a>
                @empty
                    <div class="list-group-item text-muted small py-4 text-center">All available products have healthy stock levels.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
                <h2 class="h6 fw-bold text-dark mb-0"><i class="bi bi-calendar-event-fill text-danger me-1" aria-hidden="true"></i> Upcoming Events &amp; Bulk Orders (7 Days)</h2>
                <a href="{{ route('admin.availability.index') }}" class="small fw-semibold text-decoration-none">Open calendar &rarr;</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($upcomingEvents as $eventOrder)
                    <a href="{{ route('admin.orders.show', $eventOrder) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="fw-semibold text-dark">
                                {{ $eventOrder->calendar->slot_date->format('D, M j') }}
                                @if($eventOrder->fulfillment_time)&middot; {{ \Illuminate\Support\Carbon::parse($eventOrder->fulfillment_time)->format('g:i A') }}@endif
                            </div>
                            <div class="small text-muted">
                                {{ $eventOrder->user->full_name }} &middot; {{ $eventOrder->order_type }}
                                @if($eventOrder->booking)({{ $eventOrder->booking->guest_count }} pax)@endif
                            </div>
                        </div>
                        @include('partials.status-badge', ['status' => $eventOrder->status])
                    </a>
                @empty
                    <div class="list-group-item text-muted small py-4 text-center">No catering or bulk orders scheduled in the next 7 days.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<!-- Recent Orders Table -->
<div class="card">
    <div class="card-header bg-white border-bottom p-3 d-flex align-items-center justify-content-between">
        <h2 class="h5 fw-bold text-dark mb-0">Recent Orders</h2>
        <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-dark">
            View All <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
        </a>
    </div>
    <div class="d-md-none">
        @forelse($recentOrders as $order)
            <a href="{{ route('admin.orders.show', $order) }}" class="mobile-admin-card d-block text-decoration-none text-dark">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                    <span class="fw-bold"><i class="bi bi-receipt text-danger me-1" aria-hidden="true"></i>JQ-{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}</span>
                    @include('partials.status-badge', ['status' => $order->status])
                </div>
                <div class="fw-semibold small text-dark">{{ $order->user->full_name }}</div>
                <div class="d-flex justify-content-between align-items-center small text-muted mt-1">
                    <span>{{ $order->calendar->slot_date->format('M j, Y') }}</span>
                    <span class="fw-bold text-danger">₱{{ number_format((float) $order->total_amount, 2) }}</span>
                </div>
            </a>
        @empty
            <div class="text-center text-muted py-5 px-3">
                <i class="bi bi-inbox fs-2 text-muted d-block mb-2" aria-hidden="true"></i>
                No orders recorded yet.
            </div>
        @endforelse
    </div>
    <div class="table-responsive d-none d-md-block">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th>Order Ref</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            @forelse($recentOrders as $order)
                <tr>
                    <td class="fw-bold text-dark">
                        <a href="{{ route('admin.orders.show', $order) }}" class="text-dark text-decoration-none hover-red">
                            <i class="bi bi-receipt text-danger me-1" aria-hidden="true"></i> JQ-{{ str_pad((string) $order->order_id, 4, '0', STR_PAD_LEFT) }}
                        </a>
                    </td>
                    <td>
                        <div class="fw-semibold text-dark">{{ $order->user->full_name }}</div>
                        <div class="small text-muted">{{ $order->user->email }}</div>
                    </td>
                    <td>{{ $order->calendar->slot_date->format('M j, Y') }}</td>
                    <td class="fw-bold text-danger">₱{{ number_format((float) $order->total_amount, 2) }}</td>
                    <td>
                        @include('partials.status-badge', ['status' => $order->status])
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center text-muted py-5">
                        <i class="bi bi-inbox fs-2 text-muted d-block mb-2" aria-hidden="true"></i>
                        No orders recorded yet.
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection
