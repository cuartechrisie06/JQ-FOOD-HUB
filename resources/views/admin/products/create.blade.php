@extends('layouts.admin')
@section('title', 'Add Product')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <nav aria-label="breadcrumb" class="mb-1">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ route('admin.menu.index', ['tab' => 'lumpia']) }}" class="text-decoration-none text-muted">Menu</a></li>
                <li class="breadcrumb-item active fw-semibold" aria-current="page">Add Product</li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold mb-0">Add Product</h1>
    </div>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.menu.index', ['tab' => 'lumpia']) }}">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Back to Menu
    </a>
</div>
<div class="card"><div class="card-body">
<form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data" data-once>
@csrf
@include('admin.products.form')
<div class="d-flex flex-wrap gap-2">
    <button class="btn btn-jq" type="submit"><i class="bi bi-check2-circle me-1" aria-hidden="true"></i> Save Product</button>
    <a class="btn btn-outline-dark" href="{{ route('admin.menu.index', ['tab' => 'lumpia']) }}">Cancel</a>
</div>
</form>
</div></div>
@endsection
