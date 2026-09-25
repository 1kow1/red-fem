<?php

namespace App\Http\Resources;

use App\Models\Pergunta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Equivalente ao FormularioDTO serializado (inclui `perguntas` montadas a partir
 * de `formulario_perguntas` + tabela `perguntas`, como no FormularioDTOFactory).
 *
 * - idFormularioVersaoAntiga -> formulario_pai_id
 * - medico -> relação `medico`
 */
class FormularioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'idFormularioVersaoAntiga' => $this->formulario_pai_id,
            'versao' => $this->versao,
            'liberadoParaUso' => (bool) $this->liberado_para_uso,
            'ativo' => (bool) $this->ativo,
            'titulo' => $this->titulo,
            'descricao' => $this->descricao,
            'especialidade' => $this->especialidade?->value,
            'perguntas' => $this->montarPerguntas(),
            'medico' => $this->medico
                ? (new UsuarioResource($this->medico))->resolve()
                : null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function montarPerguntas(): array
    {
        $vinculos = $this->formulario_perguntas ?? [];

        if (empty($vinculos)) {
            return [];
        }

        $ids = array_values(array_filter(array_map(
            fn ($vinculo) => $vinculo['perguntaId'] ?? null,
            $vinculos
        )));

        $perguntas = Pergunta::query()->whereIn('id', $ids)->get()->keyBy('id');

        $resultado = [];

        foreach ($vinculos as $vinculo) {
            $pergunta = $perguntas->get($vinculo['perguntaId'] ?? null);

            if ($pergunta === null) {
                continue;
            }

            $resultado[] = [
                'id' => $pergunta->id,
                'enunciado' => $pergunta->enunciado,
                'tipo' => $pergunta->tipo?->value,
                'posicao' => $vinculo['posicao'] ?? null,
                'alternativas' => $pergunta->alternativas ?? [],
            ];
        }

        return $resultado;
    }
}
