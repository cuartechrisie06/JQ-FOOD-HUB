@extends('layouts.admin')
@section('title', 'Product Categories - Admin')
@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Product Categories</h1>
        <p class="text-muted small mb-0">Organize your products into categories used across the menu and checkout rules.</p>
    </div>
    <a class="btn btn-sm btn-outline-dark" href="{{ route('admin.menu.index') }}">
        <i class="bi bi-journal-richtext me-1" aria-hidden="true"></i> Back to Menu
    </a>
</div>

<div class="card mb-4">
    <div class="card-body">
        <h2 class="h6 fw-bold mb-3">Add New Category</h2>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="row g-3 align-items-end" data-once>
            @csrf
            <div class="col-md-4">
                <label class="form-label" for="category_name">Category Name <span class="text-danger">*</span></label>
                <input id="category_name" name="category_name" class="form-control @error('category_name') is-invalid @enderror" maxlength="60" value="{{ old('category_name') }}" placeholder="e.g. Frozen Lumpia" required>
                @error('category_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="category_description">Description <span class="text-muted fw-normal">(optional)</span></label>
                <input id="category_description" name="description" class="form-control @error('description') is-invalid @enderror" maxlength="255" value="{{ old('description') }}" placeholder="Short note about this category">
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
                            <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="row g-2 align-items-center" data-once>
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
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete category {{ $category->category_name }}?" data-confirm-label="Yes, delete" data-once>
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit" @disabled($category->products_count > 0) aria-label="Delete {{ $category->category_name }}" title="{{ $category->products_count > 0 ? 'Remove or reassign products first' : 'Delete category' }}">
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

@endsection
