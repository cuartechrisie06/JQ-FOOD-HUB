@extends('layouts.admin')
@section('title', 'Sales Reports - Admin')
@section('content')

@php
    $todayStr = today()->toDateString();
    $presets = [
        'Today' => [$todayStr, $todayStr],
        'Last 7 Days' => [today()->subDays(6)->toDateString(), $todayStr],
        'This Month' => [now()->startOfMonth()->toDateString(), $todayStr],
        'Last Month' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
    ];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Sales &amp; Order Reports</h1>
        <p class="text-muted small mb-0">Report period: <strong>{{ $from->format('M j, Y') }} &ndash; {{ $to->format('M j, Y') }}</strong></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm btn-outline-danger" href="{{ route('admin.reports.pdf', request()->only('from', 'to')) }}"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Export PDF</a>
        <a class="btn btn-sm btn-outline-success" href="{{ route('admin.reports.csv', request()->only('from', 'to')) }}"><i class="bi bi-file-earmark-spreadsheet me-1" aria-hidden="true"></i>Export CSV</a>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach($presets as $label => [$pFrom, $pTo])
                @php $isActivePreset = $from->toDateString() === $pFrom && $to->toDateString() === $pTo; @endphp
                <a class="btn btn-sm {{ $isActivePreset ? 'btn-jq-dark' : 'btn-outline-dark' }}" href="{{ route('admin.reports.index', ['from' => $pFrom, 'to' => $pTo]) }}">{{ $label }}</a>
            @endforeach
        </div>
        <form class="row g-2 align-items-end" method="GET" action="{{ route('admin.reports.index') }}">
            <div class="col-sm-4 col-md-3"><label class="form-label small" for="from">From</label><input class="form-control" id="from" name="from" type="date" value="{{ $from->toDateString() }}"></div>
            <div class="col-sm-4 col-md-3"><label class="form-label small" for="to">To</label><input class="form-control" id="to" name="to" type="date" value="{{ $to->toDateString() }}"></div>
            <div class="col-sm-4 col-md-2 d-grid"><button class="btn btn-jq">Apply</button></div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card h-100 border-start border-dark border-4">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Orders Scheduled in Period</div>
                <div class="fs-3 fw-bold">{{ $ordersCount }}</div>
                <div class="text-muted" style="font-size: 0.78rem;">Counted by fulfillment / event date</div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100 border-start border-success border-4">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Verified Sales</div>
                <div class="fs-3 fw-bold text-success">₱{{ number_format((float) $totalSales, 2) }}</div>
                <div class="text-muted" style="font-size: 0.78rem;">Counted by payment verification date (includes advance down payments)</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-1">Verified Revenue by Order Type</h2>
                <p class="small text-muted mb-3">Distinct orders with payments verified in this period</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Order Type</th><th class="text-center">Orders Paid</th><th class="text-end">Verified Sales</th></tr></thead>
                        <tbody>
                            @forelse($salesByOrderType as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row->order_type }}</td>
                                    <td class="text-center">{{ $row->order_count }}</td>
                                    <td class="text-end fw-bold text-danger">₱{{ number_format((float) $row->total, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No verified payments in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold mb-1">Verified Revenue by Payment Method</h2>
                <p class="small text-muted mb-3">Breakdown of verified payments collected in this period</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Method</th><th class="text-center">Payments</th><th class="text-end">Verified Sales</th></tr></thead>
                        <tbody>
                            @forelse($salesByPaymentMethod as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row->payment_method }}</td>
                                    <td class="text-center">{{ $row->payment_count }}</td>
                                    <td class="text-end fw-bold text-success">₱{{ number_format((float) $row->total, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">No verified payments in this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4"><div class="card-body">
    <h2 class="h5 fw-bold mb-3">Verified Sales by Date</h2>
    <div style="position: relative; height: 280px;">
        <canvas id="sales-chart" data-labels="{{ json_encode($chartLabels) }}" data-values="{{ json_encode($chartValues) }}" aria-label="Verified sales for report period" role="img"></canvas>
    </div>
</div></div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h2 class="h5 fw-bold mb-3">Orders by Status</h2>
            <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead><tr><th>Status</th><th class="text-end">Orders</th></tr></thead><tbody>
            @foreach($statusCounts as $status => $count)<tr><td class="fw-semibold">{{ $status }}</td><td class="text-end">{{ $count }}</td></tr>@endforeach
            </tbody></table></div>
        </div></div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body">
            <h2 class="h5 fw-bold mb-3">Best-Selling Products</h2>
            <div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead><tr><th>Product</th><th class="text-end">Quantity sold</th></tr></thead><tbody>
            @forelse($bestSellers as $product)<tr><td class="fw-semibold">{{ $product->product_name }}</td><td class="text-end fw-bold">{{ $product->quantity_sold }}</td></tr>
            @empty<tr><td colspan="2" class="text-center text-muted py-3">No product sales in this period.</td></tr>@endforelse
            </tbody></table></div>
        </div></div>
    </div>
</div>
@endsection
