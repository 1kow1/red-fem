<?php

namespace App\Http\Requests;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação equivalente ao UsuarioDTO do Spring.
 */
class StoreUsuarioRequest extends FormRequest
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
            'cargo' => ['required', Rule::enum(Cargo::class)],
            'especialidade' => ['nullable', Rule::enum(Especialidade::class)],
            'telefone' => ['nullable', 'regex:/^\d{9,13}$/'],
            'crm' => ['nullable', 'string', 'required_if:cargo,MEDICO'],
            'ativo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Name is a mandatory field',
            'nome.min' => 'Invalid  length of nome',
            'nome.max' => 'Invalid  length of nome',
            'email.required' => 'Invalid E-mail',
            'email.email' => 'Invalid E-mail',
            'email.max' => 'Invalid  length of email',
            'cargo.required' => 'Cargo is a mandatory field',
            'cargo.enum' => 'Cargo does not exist ',
            'especialidade.enum' => 'Specialty does not exist ',
            'telefone.regex' => 'Phone number must have  9 or 13 digits (with DDD)',
            'crm.required_if' => 'CRM is mandatory for doctors',
        ];
    }
}
