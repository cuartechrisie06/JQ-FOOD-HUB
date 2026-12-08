<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FoodPackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'package_group' => ['nullable', 'string', 'max:100'],
            'package_name' => ['required', 'string', 'max:100'],
            'pricing_type' => ['sometimes', 'string', Rule::in(['Fixed', 'Per Pax'])],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'price_with_water' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'price_with_softdrinks' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'freebie' => ['nullable', 'string', 'max:100'],
            'min_pax' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'max_pax' => [
                'nullable',
                'integer',
                'min:1',
                'max:10000',
                Rule::when($this->filled('min_pax'), ['gte:min_pax']),
            ],
            'event_type' => ['required', 'string', 'max:50'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_available' => ['sometimes', 'boolean'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.item_description' => ['required_with:items', 'string', 'max:150'],
            'items.*.quantity' => ['required_with:items', 'string', 'max:50'],
            'items.*.package_item_id' => ['nullable', 'integer'],
        ];
    }
}
