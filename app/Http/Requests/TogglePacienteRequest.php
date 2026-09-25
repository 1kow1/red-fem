<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Corpo de PATCH /pacientes (RequestData { id, especialidade }).
 * `especialidade` é ignorada, como no original.
 */
class TogglePacienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required'],
        ];
    }
}
