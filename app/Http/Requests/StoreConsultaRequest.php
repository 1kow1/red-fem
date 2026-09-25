<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validação equivalente ao ConsultaDTO do Spring.
 *
 * `medicoId` é write-only e `dataHora` é um ZonedDateTime (ISO-8601).
 */
class StoreConsultaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'patientId' => ['required'],
            'medicoId' => ['required'],
            'dataHora' => ['required', 'date'],
            'tipoConsulta' => ['required', 'string'],
            'ativo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'patientId.required' => 'patientId is a mandatory field',
            'medicoId.required' => 'medicoId is a mandatory field',
            'dataHora.required' => 'Data dataHora is mandatory field',
            'dataHora.date' => 'Data dataHora is invalid',
            'tipoConsulta.required' => 'tipoConsulta is a mandatory field',
        ];
    }
}
