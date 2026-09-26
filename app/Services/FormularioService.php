<?php

namespace App\Services;

use App\Enums\TipoPergunta;
use App\Exceptions\FormularioNotFoundException;
use App\Exceptions\IllegalOperationFormException;
use App\Models\Formulario;
use App\Models\Pergunta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Equivalente a org.redefem.anamnese.services.FormularioService.
 *
 * Regras preservadas:
 * - novo formulário inicia com versão 1 e ativo = true;
 * - criar uma nova versão (idFormularioVersaoAntiga) incrementa a versão quando
 *   `id` não é informado, desativa o antigo e deslibera o antigo se o novo for
 *   liberado;
 * - formulário já liberado não pode ser alterado (401) nem "desliberado" (400);
 * - somente ACADEMICO pode operar especialidade diferente da sua (403);
 * - não é permitido reativar um formulário inativo (400).
 */
class FormularioService
{
    public function buscar(int|string $id): Formulario
    {
        $formulario = Formulario::with('medico')->find($id);

        if ($formulario === null) {
            // No Spring este caminho lançava RuntimeException (HTTP 500).
            // Aqui preservamos a intenção do @NotFoundFormDoc: 404 com a mensagem original.
            throw new FormularioNotFoundException('Formulário não encontrado');
        }

        return $formulario;
    }

    public function buscarTodos(int $page, int $size, ?bool $liberadoParaUso): LengthAwarePaginator
    {
        $query = Formulario::query()->with('medico');

        if ($liberadoParaUso !== null) {
            $query->where('liberado_para_uso', $liberadoParaUso);
        }

        return $query->orderByDesc('versao')->paginate($size, ['*'], 'page', $page + 1);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function criarFormulario(array $data, string $userRole, ?string $userEspecialidade): Formulario
    {
        $id = $data['id'] ?? null;
        $idVersaoAntiga = $data['idFormularioVersaoAntiga'] ?? null;
        $especialidade = $data['especialidade'];
        $medicoId = $data['medicoId'] ?? null;

        // Atualização de um formulário existente sem versionamento.
        if ($id !== null && ($idVersaoAntiga === null || $idVersaoAntiga === '')) {
            $existente = Formulario::find($id);

            if ($existente === null) {
                throw new FormularioNotFoundException;
            }

            if ($existente->liberado_para_uso) {
                throw new IllegalOperationFormException('Operation no allowed,formulario cannot be changed', 401);
            }

            if ($userRole !== 'ACADEMICO' && $especialidade !== $userEspecialidade) {
                throw new IllegalOperationFormException;
            }
        }

        $liberadoParaUso = (bool) ($data['liberadoParaUso'] ?? false);

        if ($idVersaoAntiga !== null && $idVersaoAntiga !== '') {
            $antigo = Formulario::find($idVersaoAntiga);

            if ($antigo === null) {
                throw new FormularioNotFoundException;
            }

            $versao = $id === null ? ((int) ($data['versao'] ?? 0) + 1) : (int) ($data['versao'] ?? 1);

            $links = $this->montarPerguntas($data['perguntas'], reutilizarExistentes: true);

            $novo = Formulario::create([
                'formulario_pai_id' => $antigo->id,
                'versao' => $versao,
                'liberado_para_uso' => $liberadoParaUso,
                'ativo' => true,
                'titulo' => $data['titulo'],
                'descricao' => $data['descricao'] ?? null,
                'especialidade' => $data['especialidade'],
                'medico_id' => $medicoId,
                'formulario_perguntas' => $links,
            ]);

            // Sempre desativa o formulário antigo ao gerar uma nova versão.
            $antigo->ativo = false;

            if ($novo->liberado_para_uso) {
                $antigo->liberado_para_uso = false;
            }

            $antigo->save();

            return $novo;
        }

        // Formulário novo (versão 1) ou atualização in-place.
        $links = $this->montarPerguntas($data['perguntas'], reutilizarExistentes: false);

        if ($id !== null) {
            $formulario = Formulario::find($id);

            if ($formulario === null) {
                throw new FormularioNotFoundException;
            }

            $formulario->update([
                'versao' => (int) ($data['versao'] ?? $formulario->versao),
                'liberado_para_uso' => $liberadoParaUso,
                'titulo' => $data['titulo'],
                'descricao' => $data['descricao'] ?? null,
                'especialidade' => $data['especialidade'],
                'medico_id' => $medicoId,
                'formulario_perguntas' => $links,
            ]);

            return $formulario;
        }

        return Formulario::create([
            'formulario_pai_id' => null,
            'versao' => 1,
            'liberado_para_uso' => $liberadoParaUso,
            'ativo' => true,
            'titulo' => $data['titulo'],
            'descricao' => $data['descricao'] ?? null,
            'especialidade' => $data['especialidade'],
            'medico_id' => $medicoId,
            'formulario_perguntas' => $links,
        ]);
    }

    /**
     * Equivalente a FormularioService.filtrar (MongoTemplate -> Eloquent).
     *
     * @param  array<string, mixed>  $filtro
     */
    public function filtrar(
        array $filtro,
        string $sort = 'versao',
        string $direction = 'desc',
        int $page = 0,
        int $size = 10,
    ): LengthAwarePaginator {
        $query = Formulario::query()->with('medico');

        $mapaArrays = [
            'titulos' => 'titulo',
            'descricoes' => 'descricao',
            'especialidades' => 'especialidade',
            'versoes' => 'versao',
            'medicoIds' => 'medico_id',
        ];

        foreach ($mapaArrays as $parametro => $coluna) {
            if (! empty($filtro[$parametro])) {
                $query->whereIn($coluna, (array) $filtro[$parametro]);
            }
        }

        foreach (['liberadoParaUso' => 'liberado_para_uso', 'ativo' => 'ativo'] as $parametro => $coluna) {
            if (! empty($filtro[$parametro])) {
                $valores = array_map(
                    fn ($v) => filter_var($v, FILTER_VALIDATE_BOOLEAN),
                    (array) $filtro[$parametro]
                );
                $query->whereIn($coluna, $valores);
            }
        }

        // `medicosNomes` é ignorado no original (não funciona com DBRef lazy).

        if (! empty($filtro['buscaGenerica'])) {
            $termo = '%'.$filtro['buscaGenerica'].'%';
            $query->where(function ($q) use ($termo) {
                $q->where('titulo', 'like', $termo)
                    ->orWhere('descricao', 'like', $termo);
            });
        }

        $colunaOrdenacao = match ($sort) {
            'liberadoParaUso' => 'liberado_para_uso',
            'titulo', 'descricao', 'especialidade', 'versao', 'ativo', 'id', 'medico_id' => $sort,
            default => 'versao',
        };

        $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';

        return $query
            ->orderBy($colunaOrdenacao, $direction)
            ->paginate($size, ['*'], 'page', $page + 1);
    }

    public function atualizarLiberadoParaUso(
        int|string $id,
        bool $liberadoParaUso,
        ?string $userEspecialidade,
        string $userRole,
    ): Formulario {
        $formulario = Formulario::find($id);

        if ($formulario === null) {
            throw new FormularioNotFoundException;
        }

        if ($userRole !== 'ACADEMICO' && $formulario->especialidade?->value !== $userEspecialidade) {
            throw new IllegalOperationFormException('Operação não permitida para esta especialidade', 403);
        }

        if ($formulario->liberado_para_uso && ! $liberadoParaUso) {
            throw new IllegalOperationFormException('Formulário já liberado não pode ser bloqueado', 400);
        }

        $formulario->liberado_para_uso = $liberadoParaUso;
        $formulario->save();

        return $formulario;
    }

    public function toggleAtivo(int|string $id): Formulario
    {
        $formulario = Formulario::find($id);

        if ($formulario === null) {
            throw new FormularioNotFoundException;
        }

        if (! $formulario->ativo) {
            throw new IllegalOperationFormException('Não é permitido reativar um formulário inativo', 400);
        }

        $formulario->ativo = false;
        $formulario->save();

        return $formulario;
    }

    /**
     * Cria (ou reutiliza) as perguntas e devolve os vínculos `formulario_perguntas`.
     *
     * @param  list<array<string, mixed>>  $perguntas
     * @return list<array{perguntaId: mixed, posicao: mixed}>
     */
    private function montarPerguntas(array $perguntas, bool $reutilizarExistentes): array
    {
        $links = [];

        foreach ($perguntas as $pergunta) {
            $perguntaId = $pergunta['id'] ?? null;
            $isNova = (bool) ($pergunta['isNova'] ?? false);

            if (! $reutilizarExistentes || $perguntaId === null || $isNova) {
                $criada = Pergunta::create([
                    'enunciado' => $pergunta['enunciado'],
                    'tipo' => TipoPergunta::from($pergunta['tipo']),
                    'alternativas' => $pergunta['alternativas'] ?? [],
                ]);

                $perguntaId = $criada->id;
            }

            $links[] = [
                'perguntaId' => $perguntaId,
                'posicao' => $pergunta['posicao'],
            ];
        }

        return $links;
    }
}
