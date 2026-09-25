<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Equivalente ao ExecucaoFormularioDTO serializado.
 *
 * Decisão documentada: o `toDTO()` do Spring sobrescrevia `dataHora` com o
 * instante atual a cada leitura (defeito). Aqui preservamos o valor persistido.
 */
class ExecucaoFormularioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'isLiberado' => (bool) $this->is_liberado,
            'idConsulta' => $this->consulta_id,
            'formularioId' => $this->formulario_id,
            'dataHora' => $this->data_hora
                ?->copy()->setTimezone('America/Sao_Paulo')->toIso8601String(),
            'usuarioDTO' => $this->usuario
                ? (new UsuarioResource($this->usuario))->resolve()
                : null,
            'formulario' => $this->formulario
                ? (new FormularioResource($this->formulario))->resolve()
                : null,
            'respostas' => $this->respostas ?? [],
            'liberadoPeloSistema' => (bool) $this->liberado_pelo_sistema,
            'preenchimentoCompleto' => (bool) $this->preenchimento_completo,
        ];
    }
}
