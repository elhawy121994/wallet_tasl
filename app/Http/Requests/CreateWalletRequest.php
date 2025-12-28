<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateWalletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'owner_name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9_]+$/', // English only: alphanumeric and underscore
                'exists:users,username' // Must exist as username in users table
            ],
            'currency' => ['nullable', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (!$this->has('currency')) {
            $this->merge(['currency' => 'SAR']);
        }
        
        // Trim owner_name (username should not have spaces, but trim just in case)
        if ($this->has('owner_name') && $this->input('owner_name')) {
            $trimmed = trim($this->input('owner_name'));
            $this->merge(['owner_name' => $trimmed]);
        }
    }

    public function messages(): array
    {
        return [
            'owner_name.required' => __('messages.validation.owner_name_required'),
            'owner_name.string' => __('messages.validation.owner_name_string'),
            'owner_name.regex' => __('messages.validation.owner_name_english_only'),
            'owner_name.exists' => __('messages.validation.owner_name_not_found'),
            'currency.regex' => __('messages.error.invalid_currency'),
        ];
    }
}

