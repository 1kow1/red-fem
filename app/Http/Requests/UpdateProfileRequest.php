<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string'],
            'email' => ['required', 'email'],
            'telefone' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Nome is mandatory',
            'email.required' => 'Email is mandatory',
            'email.email' => 'Invalid e-mail',
        ];
    }
}
