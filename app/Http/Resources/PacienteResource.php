<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Equivalente ao PacienteDTO serializado.
 *
 * - dataDeNascimento -> data_nascimento (yyyy-MM-dd)
 * - estadoCivil      -> estado_civil
 * - consultas        -> relação derivada de consultas.paciente_id
 */
class PacienteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'dataDeNascimento' => $this->data_nascimento?->format('Y-m-d'),
            'estadoCivil' => $this->estado_civil?->value,
            'profissao' => $this->profissao,
            'cidade' => $this->cidade,
            'uf' => $this->uf,
            'ativo' => (bool) $this->ativo,
            'sexo' => $this->sexo,
            'cpf' => $this->cpf,
            'consultas' => ConsultaResource::collection($this->consultas)->resolve(),
        ];
    }
}
