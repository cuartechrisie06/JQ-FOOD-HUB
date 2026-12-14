<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->product_id;

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'category_id')],
            'product_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('products', 'product_name')
                    ->where(fn ($query) => $query->where('category_id', $this->input('category_id')))
                    ->ignore($productId, 'product_id'),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:20'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'price_options' => ['nullable', 'array', 'max:10'],
            'price_options.*.label' => ['nullable', 'string', 'max:30', 'required_with:price_options.*.price'],
            'price_options.*.price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2', 'required_with:price_options.*.label'],
            'variant_options_text' => ['nullable', 'string', 'max:255'],
            'stock_qty' => ['required', 'integer', 'min:0', 'max:100000'],
            'lead_time_days' => ['required', 'integer', 'min:0', 'max:365'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_available' => ['sometimes', 'boolean'],
        ];
    }
}
