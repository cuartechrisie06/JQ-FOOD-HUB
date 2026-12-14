<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CartQuantityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'price_option' => ['nullable', 'string', 'max:50'],
            'variant_option' => ['nullable', 'string', 'max:50'],
            'cart_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
