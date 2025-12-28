<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9_]+$/', // English only: alphanumeric and underscore
                'unique:users,username'
            ],
            'password' => ['required', 'string', 'min:8'],
            'national_id' => ['nullable', 'string', 'size:10', 'unique:users,national_id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Trim username (should not have spaces, but trim just in case)
        if ($this->has('username') && $this->input('username')) {
            $trimmed = trim($this->input('username'));
            $this->merge(['username' => $trimmed]);
        }
    }

    public function messages(): array
    {
        return [
            'name.required' => __('messages.validation.name_required'),
            'email.required' => __('messages.validation.email_required'),
            'email.email' => __('messages.validation.email_invalid'),
            'email.unique' => __('messages.validation.email_exists'),
            'username.required' => __('messages.validation.username_required'),
            'username.regex' => __('messages.validation.username_english_only'),
            'username.unique' => __('messages.validation.username_exists'),
            'password.required' => __('messages.validation.password_required'),
            'password.min' => __('messages.validation.password_min'),
            'national_id.size' => __('messages.validation.national_id_size'),
            'national_id.unique' => __('messages.validation.national_id_exists'),
        ];
    }
}
