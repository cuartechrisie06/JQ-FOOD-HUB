<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxAdvanceDays = (int) config('jqfood.max_order_advance_days', 90);
        $maxDate = today()->addDays($maxAdvanceDays)->toDateString();
        $openTime = (string) config('jqfood.store_open_time', '08:00');
        $closeTime = (string) config('jqfood.store_close_time', '18:00');

        return [
            'fulfillment_method' => ['required', Rule::in(['Pickup', 'Delivery'])],
            'fulfillment_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.$maxDate],
            'fulfillment_time' => [
                'required',
                'date_format:H:i',
                function (string $attribute, mixed $value, \Closure $fail) use ($openTime, $closeTime): void {
                    if (! is_string($value) || $value < $openTime || $value > $closeTime) {
                        $openLabel = Carbon::createFromFormat('H:i', $openTime)->format('g:i A');
                        $closeLabel = Carbon::createFromFormat('H:i', $closeTime)->format('g:i A');
                        $fail("Please choose a preferred time within store hours ({$openLabel} – {$closeLabel}).");
                    }
                },
            ],
            'delivery_address' => [
                Rule::requiredIf(
                    $this->input('fulfillment_method') === 'Delivery'
                    && ! $this->user()?->address
                ),
                'nullable',
                'string',
                'max:255',
            ],
            'payment_method' => ['required', Rule::in(['Cash', 'E-Wallet', 'Bank Transfer'])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
