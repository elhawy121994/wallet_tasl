<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class WithdrawRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => __('messages.validation.amount_required'),
            'amount.integer' => __('messages.validation.amount_integer'),
            'amount.min' => __('messages.validation.amount_min'),
        ];
    }
}

