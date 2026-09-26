<?php

namespace App\Http\Requests;

use App\Enums\Especialidade;
use App\Enums\TipoPergunta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validação equivalente ao FormularioDTO e às listas aninhadas de
 * PerguntaDTO/Alternativa.
 */
class StoreFormularioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id' => ['nullable'],
            'idFormularioVersaoAntiga' => ['nullable'],
            'versao' => ['nullable', 'integer'],
            'liberadoParaUso' => ['nullable', 'boolean'],
            'ativo' => ['nullable', 'boolean'],

            'titulo' => ['required', 'string'],
            'descricao' => ['nullable', 'string'],
            'especialidade' => ['required', Rule::enum(Especialidade::class)],

            'perguntas' => ['present', 'array'],
            'perguntas.*.id' => ['nullable'],
            'perguntas.*.isNova' => ['required', 'boolean'],
            'perguntas.*.enunciado' => ['required', 'string', 'max:500'],
            'perguntas.*.tipo' => ['required', Rule::enum(TipoPergunta::class)],
            'perguntas.*.posicao' => ['required', 'integer'],

            'perguntas.*.alternativas' => ['present', 'array'],
            'perguntas.*.alternativas.*.texto' => ['required', 'string'],
            'perguntas.*.alternativas.*.posicao' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required' => 'Title is a mandatory field',
            'especialidade.required' => 'Especialidade is a mandatory field',
            'especialidade.enum' => 'Specialty does not exist ',
            'perguntas.required' => 'Questions is a mandatory field',
            'perguntas.present' => 'Questions is a mandatory field',
            'perguntas.*.isNova.required' => 'isNova is a mandatory field',
            'perguntas.*.enunciado.required' => 'Enunciado is a mandatory field',
            'perguntas.*.enunciado.max' => 'Invalid length of enunciado,the max length is 500',
            'perguntas.*.tipo.required' => 'Type is a mandatory field',
            'perguntas.*.posicao.required' => 'Position is a mandatory field',
            'perguntas.*.alternativas.required' => 'Alternatives is a mandatory field',
            'perguntas.*.alternativas.present' => 'Alternatives is a mandatory field',
            'perguntas.*.alternativas.*.texto.required' => 'Texto is a mandatory field',
            'perguntas.*.alternativas.*.posicao.required' => 'Posição is a mandatory field',
        ];
    }
}
