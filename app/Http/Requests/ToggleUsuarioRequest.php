<?php

namespace App\Http\Requests;

use App\Enums\Especialidade;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Corpo de PATCH /users (RequestData { id, especialidade }).
 *
 * Observação: no Spring, `especialidade` é aceito mas ignorado — o serviço
 * apenas alterna o campo `ativo`. O comportamento é preservado.
 */
class ToggleUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['required'],
            'especialidade' => ['nullable', Rule::enum(Especialidade::class)],
        ];
    }
}
