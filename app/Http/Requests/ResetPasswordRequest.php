<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'senha' => [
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
            'token.required' => 'Token is mandatory',
            'senha.required' => 'Password is mandatory',
            'senha.min' => 'Password must be at least 8 characters',
            'senha.regex' => 'Password must contain at least one lowercase letter, one uppercase letter, one number, and one special character (@$!%*?&)',
        ];
    }
}
