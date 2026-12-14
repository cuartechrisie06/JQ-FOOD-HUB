<div class="row g-3">
<div class="col-md-6">
    <label class="form-label" for="category_id">Category <span class="text-danger">*</span></label>
    <select id="category_id" class="form-select @error('category_id') is-invalid @enderror" name="category_id" required>
        <option value="">Select category</option>
        @foreach($categories as $category)
            <option value="{{ $category->category_id }}" @selected(old('category_id', $product->category_id ?? '') == $category->category_id)>{{ $category->category_name }}</option>
        @endforeach
    </select>
    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="product_name">Product Name <span class="text-danger">*</span></label>
    <input id="product_name" class="form-control @error('product_name') is-invalid @enderror" name="product_name" value="{{ old('product_name', $product->product_name ?? '') }}" required>
    @error('product_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-12">
    <label class="form-label" for="product_description">Description <span class="text-muted fw-normal">(optional)</span></label>
    <textarea id="product_description" class="form-control @error('description') is-invalid @enderror" name="description">{{ old('description', $product->description ?? '') }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label class="form-label" for="unit">Unit <span class="text-danger">*</span></label>
    <input id="unit" class="form-control @error('unit') is-invalid @enderror" name="unit" value="{{ old('unit', $product->unit ?? '') }}" placeholder="e.g., 10 pcs, 12 pcs, pack" required>
    @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label class="form-label" for="unit_price">Unit Price (₱) <span class="text-danger">*</span></label>
    <input id="unit_price" type="number" step="0.01" min="0" class="form-control @error('unit_price') is-invalid @enderror" name="unit_price" value="{{ old('unit_price', $product->unit_price ?? '') }}" required>
    @error('unit_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text">Synced from the first pack option below when tier prices are added.</div>
</div>
<div class="col-md-4">
    <label class="form-label" for="stock_qty">Stock Quantity <span class="text-danger">*</span></label>
    <input id="stock_qty" type="number" min="0" class="form-control @error('stock_qty') is-invalid @enderror" name="stock_qty" value="{{ old('stock_qty', $product->stock_qty ?? 0) }}" required>
    @error('stock_qty')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label class="form-label" for="lead_time_days">Lead Time (days) <span class="text-danger">*</span></label>
    <input id="lead_time_days" type="number" min="0" class="form-control @error('lead_time_days') is-invalid @enderror" name="lead_time_days" value="{{ old('lead_time_days', $product->lead_time_days ?? 0) }}" required>
    @error('lead_time_days')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-8">
    <label class="form-label" for="image">Photo</label>
    <div class="d-flex flex-wrap gap-3 align-items-start">
        <img data-image-preview class="img-preview @if(! (isset($product) && $product->has_image)) d-none @endif" src="{{ isset($product) ? $product->image_url : '' }}" alt="Current product photo">
        <div class="flex-grow-1" style="min-width:220px">
            <input id="image" type="file" class="form-control @error('image') is-invalid @enderror" name="image" accept="image/jpeg,image/png,image/webp" data-image-input aria-describedby="image-help">
            @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div id="image-help" class="form-text">Customers order with their eyes: use a bright, close-up 4:3 photo (JPG, PNG or WebP). Products without a photo show a plain placeholder.</div>
        </div>
    </div>
</div>
<div class="col-md-4 d-flex align-items-end">
    <div class="form-check mb-2">
        <input type="hidden" name="is_available" value="0">
        <input class="form-check-input" type="checkbox" id="is_available" name="is_available" value="1" @checked(old('is_available', $product->is_available ?? 1))>
        <label class="form-check-label" for="is_available">Available</label>
    </div>
</div>
<div class="col-12">
    <label class="form-label" for="variant_options_text">Flavor / Filling Choices <span class="text-muted fw-normal">(optional, comma-separated)</span></label>
    @php
        $defaultVariantText = isset($product) && $product->hasVariantOptions()
            ? implode(', ', $product->normalizedVariantOptions())
            : '';
    @endphp
    <input id="variant_options_text" class="form-control @error('variant_options_text') is-invalid @enderror" name="variant_options_text" value="{{ old('variant_options_text', $defaultVariantText) }}" placeholder="e.g., Chicken, Pork">
    @error('variant_options_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text">Leave blank if this product has no flavor or filling choice.</div>
</div>
</div>

<hr class="my-4">
<div class="d-flex justify-content-between align-items-center mb-2">
    <div>
        <h2 class="h6 fw-bold mb-0">Pack Size / Tier Prices <span class="text-muted fw-normal">(optional)</span></h2>
        <div class="small text-muted">Add multiple pack sizes (e.g., 10 pcs at ₱275 and 20 pcs at ₱550). Leave empty for single-price items.</div>
    </div>
    <button type="button" class="btn btn-sm btn-outline-dark" id="add-price-option">Add Pack Option</button>
</div>
<div id="product-price-options">
    @php
        $existingPriceOptions = old(
            'price_options',
            isset($product) ? $product->normalizedPriceOptions() : []
        );
    @endphp
    @foreach($existingPriceOptions as $optIndex => $opt)
        <div class="row g-2 mb-2 product-price-option">
            <div class="col-md-6">
                <input class="form-control @error("price_options.{$optIndex}.label") is-invalid @enderror" name="price_options[{{ $optIndex }}][label]" value="{{ $opt['label'] ?? '' }}" placeholder="Pack label (e.g., 10 pcs)" aria-label="Pack label">
                @error("price_options.{$optIndex}.label")<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <input type="number" step="0.01" min="0" class="form-control @error("price_options.{$optIndex}.price") is-invalid @enderror" name="price_options[{{ $optIndex }}][price]" value="{{ $opt['price'] ?? '' }}" placeholder="Price (₱)" aria-label="Pack price">
                @error("price_options.{$optIndex}.price")<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-outline-danger w-100 remove-price-option">Remove</button>
            </div>
        </div>
    @endforeach
</div>
<template id="product-price-option-template">
    <div class="row g-2 mb-2 product-price-option">
        <div class="col-md-6">
            <input class="form-control" name="price_options[__INDEX__][label]" placeholder="Pack label (e.g., 10 pcs)" aria-label="Pack label">
        </div>
        <div class="col-md-4">
            <input type="number" step="0.01" min="0" class="form-control" name="price_options[__INDEX__][price]" placeholder="Price (₱)" aria-label="Pack price">
        </div>
        <div class="col-md-2">
            <button type="button" class="btn btn-outline-danger w-100 remove-price-option">Remove</button>
        </div>
    </div>
</template>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('product-price-options');
    const template = document.getElementById('product-price-option-template');
    const addBtn = document.getElementById('add-price-option');
    if (!container || !template || !addBtn) return;
    let nextIndex = container.querySelectorAll('.product-price-option').length;
    addBtn.addEventListener('click', function () {
        const index = nextIndex++;
        container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index));
    });
    container.addEventListener('click', function (event) {
        if (event.target.classList.contains('remove-price-option')) {
            event.target.closest('.product-price-option')?.remove();
        }
    });
});
</script>
<div class="mt-3"></div>
