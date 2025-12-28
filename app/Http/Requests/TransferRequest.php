<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_wallet_id' => ['required', 'integer', 'exists:wallets,id'],
            'to_wallet_id' => ['required', 'integer', 'exists:wallets,id', 'different:from_wallet_id'],
            'amount' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'from_wallet_id.required' => __('messages.validation.from_wallet_required'),
            'from_wallet_id.exists' => __('messages.validation.from_wallet_exists'),
            'to_wallet_id.required' => __('messages.validation.to_wallet_required'),
            'to_wallet_id.exists' => __('messages.validation.to_wallet_exists'),
            'to_wallet_id.different' => __('messages.validation.wallets_different'),
            'amount.required' => __('messages.validation.amount_required'),
            'amount.integer' => __('messages.validation.amount_integer'),
            'amount.min' => __('messages.validation.amount_min'),
        ];
    }
}

