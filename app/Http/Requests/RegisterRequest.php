<?php

namespace App\Http\Requests;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Endpoint de conveniência POST /register (não existe no Spring).
 *
 * Criado para permitir cadastro + login imediato durante os testes da migração.
 * Reaproveita as regras do UsuarioDTO acrescentando `senha` e exigindo que o
 * usuário defina a própria senha (temporary_password = false).
 */
class RegisterRequest extends FormRequest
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
            'senha' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[@$!%*?&]).{8,}$/',
            ],
            'cargo' => ['required', Rule::enum(Cargo::class)],
            'especialidade' => ['nullable', Rule::enum(Especialidade::class), 'required_if:cargo,MEDICO'],
            'telefone' => ['nullable', 'regex:/^\d{9,13}$/'],
            'crm' => ['nullable', 'string', 'required_if:cargo,MEDICO'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Name is a mandatory field',
            'nome.min' => 'Invalid  length of nome',
            'nome.max' => 'Invalid  length of nome',
            'email.required' => 'Email is mandatory',
            'email.email' => 'Invalid e-mail',
            'senha.required' => 'Senha is mandatory',
            'senha.min' => 'Password must be at least 8 characters',
            'senha.regex' => 'Password must contain at least one lowercase letter, one uppercase letter, one number, and one special character (@$!%*?&)',
            'cargo.required' => 'Cargo is a mandatory field',
            'cargo.enum' => 'Cargo does not exist ',
            'especialidade.enum' => 'Specialty does not exist ',
            'especialidade.required_if' => 'Especialidade cannot be null',
            'telefone.regex' => 'Phone number must have  9 or 13 digits (with DDD)',
            'crm.required_if' => 'CRM is mandatory for doctors',
        ];
    }
}
