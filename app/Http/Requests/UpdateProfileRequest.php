<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['full_name', 'phone', 'address', 'business_name'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $normalized[$field] = trim($this->input($field));
            }
        }

        if ($this->has('email') && is_string($this->input('email'))) {
            $normalized['email'] = Str::lower(trim($this->input('email')));
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        $user = $this->user();
        $emailSubmitted = $this->has('email');
        $isChangingEmail = $emailSubmitted
            && Str::lower(trim((string) $this->input('email'))) !== Str::lower((string) $user->email);

        return [
            'full_name' => ['required', 'string', 'max:100'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($user->user_id, 'user_id'),
            ],
            'current_password' => [
                Rule::requiredIf($isChangingEmail),
                'nullable',
                'string',
            ],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'customer_type' => ['required', Rule::in(['Individual', 'Business'])],
            'business_name' => [
                Rule::requiredIf($this->input('customer_type') === 'Business'),
                'nullable',
                'string',
                'max:100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Please enter your current password to request an email change.',
            'phone.regex' => 'Please enter a valid contact number (digits, spaces, +, or -).',
            'business_name.required' => 'Please enter your business or organization name.',
        ];
    }
}
