<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdminChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'senha' => ['required', 'string', 'min:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'senha.required' => 'Password is required',
            'senha.min' => 'Password must be at least 6 characters',
        ];
    }
}
