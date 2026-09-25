<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangeOwnPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'senhaAtual' => ['required', 'string'],
            'novaSenha' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[@$!%*?&]).{8,}$/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'senhaAtual.required' => 'Current password is required',
            'novaSenha.required' => 'New password is required',
            'novaSenha.min' => 'Password must be at least 8 characters',
            'novaSenha.regex' => 'Password must contain at least one lowercase letter, one uppercase letter, one number, and one special character (@$!%*?&)',
        ];
    }
}
