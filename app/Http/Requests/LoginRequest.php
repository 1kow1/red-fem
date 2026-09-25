<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // AuthRequest.email: @Email (sem @NotBlank)
            'email' => ['email'],
            // AuthRequest.senha: @NotBlank
            'senha' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.email' => 'Invalid e-mail',
            'senha.required' => 'Senha is mandatory',
        ];
    }
}
