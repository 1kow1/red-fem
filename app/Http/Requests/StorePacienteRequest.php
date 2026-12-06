<?php

namespace App\Http\Requests;

use App\Enums\EstadoCivil;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação equivalente ao PacienteDTO do Spring.
 */
class StorePacienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['nullable', 'email', 'max:254'],
            'telefone' => ['nullable', 'regex:/^\d{10,11}$/'],
            'dataDeNascimento' => ['required', 'date_format:Y-m-d'],
            'estadoCivil' => ['required', Rule::enum(EstadoCivil::class)],
            'profissao' => ['required', 'string'],
            'cidade' => ['required', 'string', 'max:30'],
            'uf' => ['required', 'string', 'size:2'],
            'ativo' => ['nullable', 'boolean'],
            'sexo' => ['required', 'string', 'size:1'],
            'cpf' => ['required', 'string', 'size:11'],
        ];
    }

    public function messages(): array
    {
        return [
            'nome.required' => 'Name is a mandatory field',
            'nome.min' => 'Invalid  length of nome',
            'nome.max' => 'Invalid  length of nome',
            'email.email' => 'Invalid E-mail',
            'email.max' => 'Invalid  length of email',
            'telefone.regex' => 'Phone number must have  10 or 11 digits (with DDD)',
            'dataDeNascimento.required' => 'Date of birth is a mandatory field',
            'dataDeNascimento.date_format' => 'Date of birth is invalid',
            'estadoCivil.required' => 'Marital status is a mandatory field',
            'estadoCivil.enum' => 'EstadoCivil does not exist ',
            'profissao.required' => 'Profession is a mandatory field',
            'cidade.required' => 'City is a mandatory field',
            'cidade.max' => 'Invalid length of cidade',
            'uf.required' => 'State is a mandatory field',
            'uf.size' => 'State uf must have 2 characters',
            'sexo.required' => 'Gender is a mandatory field',
            'sexo.size' => 'Gender must have 1 character',
            'cpf.required' => 'CPF is a mandatory field',
            'cpf.size' => 'CPF must have 11 digits',
        ];
    }
}
