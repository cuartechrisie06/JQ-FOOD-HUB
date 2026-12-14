@php $selectedPricingType = old('pricing_type', $package->pricing_type ?? 'Fixed'); @endphp
<div class="row g-3">
<div class="col-md-5">
    <label class="form-label" for="package_name">Package Name <span class="text-danger">*</span></label>
    <input id="package_name" class="form-control @error('package_name') is-invalid @enderror" name="package_name" value="{{ old('package_name', $package->package_name ?? '') }}" required>
    @error('package_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-4">
    <label class="form-label" for="package_group">Package Group <span class="text-muted fw-normal">(optional)</span></label>
    <input id="package_group" class="form-control @error('package_group') is-invalid @enderror" name="package_group" list="package-groups" value="{{ old('package_group', $package->package_group ?? '') }}" placeholder="e.g., Food Packages, Budget Meals, Snacks, Buffet Meals">
    <datalist id="package-groups"><option value="Food Packages"><option value="Budget Meals"><option value="Snacks"><option value="Buffet Meals"></datalist>
    @error('package_group')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-3">
    <label class="form-label" for="pricing_type">Pricing Type <span class="text-danger">*</span></label>
    <select id="pricing_type" class="form-select @error('pricing_type') is-invalid @enderror" name="pricing_type" data-package-pricing-type>
        <option value="Fixed" @selected($selectedPricingType === 'Fixed')>Fixed Price</option>
        <option value="Per Pax" @selected($selectedPricingType === 'Per Pax')>Per Pax</option>
    </select>
    @error('pricing_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="event_type">Event Type <span class="text-danger">*</span></label>
    <input id="event_type" class="form-control @error('event_type') is-invalid @enderror" name="event_type" value="{{ old('event_type', $package->event_type ?? '') }}" required>
    @error('event_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-md-6">
    <label class="form-label" for="freebie">Freebie <span class="text-muted fw-normal">(optional)</span></label>
    <input id="freebie" class="form-control @error('freebie') is-invalid @enderror" name="freebie" value="{{ old('freebie', $package->freebie ?? '') }}" placeholder="e.g., Free Fresh Fruits">
    @error('freebie')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-12">
    <label class="form-label" for="package_description">Description <span class="text-muted fw-normal">(optional)</span></label>
    <textarea id="package_description" class="form-control @error('description') is-invalid @enderror" name="description" rows="2">{{ old('description', $package->description ?? '') }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-sm-6 col-md-4">
    <label class="form-label" for="price">Base / Solo Price (₱) <span class="text-danger">*</span></label>
    <input id="price" type="number" step="0.01" min="0" class="form-control @error('price') is-invalid @enderror" name="price" value="{{ old('price', $package->price ?? '') }}" required>
    @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-sm-6 col-md-4" data-per-pax-field @if($selectedPricingType !== 'Per Pax') hidden @endif>
    <label class="form-label" for="price_with_water">With Water (₱) <span class="text-muted fw-normal">(Per Pax)</span></label>
    <input id="price_with_water" type="number" step="0.01" min="0" class="form-control @error('price_with_water') is-invalid @enderror" name="price_with_water" value="{{ old('price_with_water', $package->price_with_water ?? '') }}">
    @error('price_with_water')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-sm-6 col-md-4" data-per-pax-field @if($selectedPricingType !== 'Per Pax') hidden @endif>
    <label class="form-label" for="price_with_softdrinks">With Softdrinks (₱) <span class="text-muted fw-normal">(Per Pax)</span></label>
    <input id="price_with_softdrinks" type="number" step="0.01" min="0" class="form-control @error('price_with_softdrinks') is-invalid @enderror" name="price_with_softdrinks" value="{{ old('price_with_softdrinks', $package->price_with_softdrinks ?? '') }}">
    @error('price_with_softdrinks')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-sm-6 col-md-4">
    <label class="form-label" for="min_pax">Minimum Pax <span class="text-muted fw-normal">(optional)</span></label>
    <input id="min_pax" type="number" min="1" class="form-control @error('min_pax') is-invalid @enderror" name="min_pax" value="{{ old('min_pax', $package->min_pax ?? '') }}">
    @error('min_pax')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-sm-6 col-md-4">
    <label class="form-label" for="max_pax">Maximum Pax <span class="text-muted fw-normal">(optional)</span></label>
    <input id="max_pax" type="number" min="1" class="form-control @error('max_pax') is-invalid @enderror" name="max_pax" value="{{ old('max_pax', $package->max_pax ?? '') }}">
    @error('max_pax')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="col-12">
    <label class="form-label" for="package_image">Photo</label>
    <div class="d-flex flex-wrap gap-3 align-items-start">
        <img data-image-preview class="img-preview @if(! (isset($package) && $package->has_image)) d-none @endif" src="{{ isset($package) ? $package->image_url : '' }}" alt="Current package photo">
        <div class="flex-grow-1" style="min-width:220px">
            <input id="package_image" type="file" class="form-control @error('image') is-invalid @enderror" name="image" accept="image/jpeg,image/png,image/webp" data-image-input aria-describedby="package-image-help">
            @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div id="package-image-help" class="form-text">Upload a clear 4:3 photo of the catering set or spread (JPG, PNG, or WebP).</div>
        </div>
    </div>
</div>
<div class="col-12">
    <div class="form-check">
        <input type="hidden" name="is_available" value="0">
        <input class="form-check-input" type="checkbox" id="package_available" name="is_available" value="1" @checked(old('is_available', $package->is_available ?? 1))>
        <label class="form-check-label" for="package_available">Available</label>
    </div>
</div>
</div>

<hr>
<div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Package Items</h2><button type="button" class="btn btn-sm btn-outline-dark" id="add-item">Add Inclusion</button></div>
<div id="package-items">
@php $existingItems = old('items', isset($package) ? $package->items->map(fn ($item) => ['item_description' => $item->item_description, 'quantity' => $item->quantity])->all() : []); @endphp
@foreach($existingItems as $itemIndex => $item)
<div class="row g-2 mb-2 package-item">
<div class="col-md-7"><input class="form-control" name="items[{{ $itemIndex }}][item_description]" value="{{ $item['item_description'] }}" placeholder="Item description" aria-label="Package item description" required></div>
<div class="col-md-3"><input class="form-control" name="items[{{ $itemIndex }}][quantity]" value="{{ $item['quantity'] }}" placeholder="Quantity" aria-label="Package item quantity" required></div>
<div class="col-md-2"><button type="button" class="btn btn-outline-danger remove-item">Remove</button></div>
</div>
@endforeach
</div>
<template id="package-item-template">
<div class="row g-2 mb-2 package-item">
<div class="col-md-7"><input class="form-control" name="items[__INDEX__][item_description]" placeholder="Item description" aria-label="Package item description" required></div>
<div class="col-md-3"><input class="form-control" name="items[__INDEX__][quantity]" placeholder="Quantity" aria-label="Package item quantity" required></div>
<div class="col-md-2"><button type="button" class="btn btn-outline-danger remove-item">Remove</button></div>
</div>
</template>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('package-items');
    const template = document.getElementById('package-item-template');
    let nextIndex = container.querySelectorAll('.package-item').length;
    document.getElementById('add-item').addEventListener('click', function () {
        const index = nextIndex++;
        container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index));
    });
    container.addEventListener('click', function (event) {
        if (event.target.classList.contains('remove-item')) event.target.closest('.package-item').remove();
    });
});
</script>
