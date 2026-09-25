<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Equivalente ao ConsultaDTO serializado.
 *
 * - patientId  -> paciente_id
 * - usuarioDTO -> relação `medico`
 * - dataHora   -> convertido para America/Sao_Paulo (ConverterDateUtil.toFuso)
 */
class ConsultaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patientId' => $this->paciente_id,
            'execucaoFormulario' => $this->execucaoFormulario
                ? (new ExecucaoFormularioResource($this->execucaoFormulario))->resolve()
                : null,
            'dataHora' => $this->data_hora
                ?->copy()->setTimezone('America/Sao_Paulo')->toIso8601String(),
            'usuarioDTO' => $this->medico
                ? (new UsuarioResource($this->medico))->resolve()
                : null,
            'pacienteNome' => $this->paciente_nome,
            'tipoConsulta' => $this->tipo_consulta,
            'ativo' => (bool) $this->ativo,
            'status' => $this->status?->value,
        ];
    }
}
