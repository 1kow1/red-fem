<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação equivalente ao ExecucaoFormularioDTO.
 *
 * `formulario` e `liberadoPeloSistema` são read-only no Spring; `dataHora` é
 * gerado pelo @CreatedDate (não lido do payload).
 */
class StoreExecucaoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['nullable'],
            'isLiberado' => ['nullable', 'boolean'],
            'idConsulta' => ['required'],
            'formularioId' => ['required'],
            'dataHora' => ['nullable', 'date'],
            'usuarioDTO' => ['required', 'array'],
            'usuarioDTO.id' => ['nullable'],
            'respostas' => ['present', 'array'],
            'preenchimentoCompleto' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'idConsulta.required' => 'id of Consulta is mandatory field',
            'formularioId.required' => 'Id of formulario',
            'usuarioDTO.required' => 'Usuario is a mandatory field',
            'respostas.present' => 'Respostas is a mandatory field',
        ];
    }
}
