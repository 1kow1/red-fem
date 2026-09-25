<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Equivalente ao UsuarioDTO serializado pelo Spring.
 *
 * Mapeamento de nomes:
 * - created_at -> dataCriacao
 * - updated_at -> dataAtualizacao
 *
 * O `id` é numérico (bigint), decorrente da decisão de chave primária aprovada;
 * no Spring era uma String (ObjectId).
 */
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'email' => $this->email,
            'cargo' => $this->cargo?->value,
            'especialidade' => $this->especialidade?->value,
            'telefone' => $this->telefone,
            'crm' => $this->crm,
            'ativo' => (bool) $this->ativo,
            'dataCriacao' => $this->created_at?->toJSON(),
            'dataAtualizacao' => $this->updated_at?->toJSON(),
        ];
    }
}
