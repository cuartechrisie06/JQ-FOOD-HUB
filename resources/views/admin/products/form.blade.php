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
    <input id="unit" class="form-control @error('unit') is-invalid @enderror" name="unit" value="{{ old('unit', $product->unit ?? '') }}" placeholder="pack, box" required>
    @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label class="form-label" for="unit_price">Unit Price (₱) <span class="text-danger">*</span></label>
    <input id="unit_price" type="number" step="0.01" min="0" class="form-control @error('unit_price') is-invalid @enderror" name="unit_price" value="{{ old('unit_price', $product->unit_price ?? '') }}" required>
    @error('unit_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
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
</div>
<div class="mt-3"></div>
