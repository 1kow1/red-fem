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
            'nome' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:254'],
            'telefone' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Nome is mandatory',
            'email.required' => 'Email is mandatory',
            'email.email' => 'Invalid e-mail',
            'nome.min' => 'Invalid  length of nome',
            'nome.max' => 'Invalid  length of nome',
            'email.max' => 'Invalid  length of email',
        ];
    }
}
