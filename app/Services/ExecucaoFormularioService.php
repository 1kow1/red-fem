<?php

namespace App\Services;

use App\Enums\Especialidade;
use App\Enums\Status;
use App\Exceptions\ConsultaNotFoundException;
use App\Exceptions\ExecucaoFormularioNotFoundException;
use App\Exceptions\ExecucaoNoAllowedOperationException;
use App\Exceptions\ExecutionFormulatioIllegalOperationException;
use App\Exceptions\FormularioNotFoundException;
use App\Exceptions\IllegalOperationFormException;
use App\Models\Consulta;
use App\Models\ExecucaoFormulario;
use App\Models\Formulario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * Equivalente a org.redefem.anamnese.services.ExecucaoFormularioService.
 *
 * Regras preservadas:
 * - salvar exige formulário e consulta existentes; consulta CANCELADA é
 *   bloqueada (400);
 * - usuário não-ACADEMICO só opera na sua especialidade (403);
 * - liberar não é permitido para ACADEMICO (403), marca isLiberado e
 *   preenchimentoCompleto e conclui a consulta (status CONCLUIDA);
 * - execução liberada não aceita alteração (404 com mensagem específica).
 */
class ExecucaoFormularioService
{
    private const RELACOES = ['usuario', 'formulario.medico'];

    public function salvar(array $data, ?string $especialidade, string $userRole): ExecucaoFormulario
    {
        $formulario = Formulario::find($data['formularioId']);

        if ($formulario === null) {
            throw new FormularioNotFoundException;
        }

        $this->validarEspecialidade($formulario, $especialidade, $userRole);

        $consulta = Consulta::find($data['idConsulta']);

        if ($consulta === null) {
            throw new ConsultaNotFoundException;
        }

        if ($consulta->status === Status::CANCELADA) {
            throw new ExecutionFormulatioIllegalOperationException('Consulta is CANCELADA,exec is not allowed');
        }

        $usuarioId = $data['usuarioDTO']['id'] ?? null;

        $execucao = ExecucaoFormulario::create([
            'consulta_id' => $consulta->id,
            'formulario_id' => $formulario->id,
            'usuario_id' => $usuarioId,
            'is_liberado' => $data['isLiberado'] ?? false,
            'liberado_pelo_sistema' => false,
            'preenchimento_completo' => $data['preenchimentoCompleto'] ?? false,
            'data_hora' => now(),
            'respostas' => $data['respostas'] ?? [],
        ]);

        $consulta->execucao_formulario_id = $execucao->id;
        $consulta->save();

        return $execucao;
    }

    public function liberar(int|string $id, ?string $especialidade, string $userRole): ExecucaoFormulario
    {
        $execucao = ExecucaoFormulario::with('formulario')->find($id);

        if ($execucao === null) {
            throw new ExecucaoFormularioNotFoundException;
        }

        $consulta = Consulta::find($execucao->consulta_id);

        if ($consulta === null) {
            throw new ConsultaNotFoundException;
        }

        if ($userRole === 'ACADEMICO') {
            throw new ExecucaoNoAllowedOperationException;
        }

        if ($especialidade !== null && $especialidade !== 'N/A') {
            try {
                $especialidadeEnum = Especialidade::from(strtoupper($especialidade));
            } catch (\ValueError) {
                throw new ExecucaoNoAllowedOperationException;
            }

            if ($execucao->formulario?->especialidade !== $especialidadeEnum) {
                throw new ExecucaoNoAllowedOperationException;
            }
        }

        if (! $execucao->preenchimento_completo) {
            $execucao->preenchimento_completo = true;
        }

        $execucao->is_liberado = true;
        $consulta->status = Status::CONCLUIDA;
        $consulta->execucao_formulario_id = $execucao->id;

        $execucao->save();
        $consulta->save();

        return $execucao;
    }

    /**
     * @param  Collection<int, ExecucaoFormulario>  $execucoes
     */
    public function liberarFormularios(Collection $execucoes): void
    {
        $execucoes->each(fn (ExecucaoFormulario $execucao) => $execucao->save());
    }

    /**
     * O sort original usava "dataCriacao" (campo inexistente na entidade).
     * Aqui usamos created_at, que representa a data de criação.
     */
    public function listar(int $page, int $size, bool $isLiberado): LengthAwarePaginator
    {
        return ExecucaoFormulario::query()
            ->with(self::RELACOES)
            ->where('is_liberado', $isLiberado)
            ->orderByDesc('created_at')
            ->paginate($size, ['*'], 'page', $page + 1);
    }

    public function buscar(int|string $id): ExecucaoFormulario
    {
        $execucao = ExecucaoFormulario::with(self::RELACOES)->find($id);

        if ($execucao === null) {
            throw new ExecucaoFormularioNotFoundException;
        }

        return $execucao;
    }

    public function deletar(int|string $id): void
    {
        $execucao = ExecucaoFormulario::find($id);

        if ($execucao === null) {
            throw new ExecucaoFormularioNotFoundException;
        }

        // Remove o vínculo reverso antes de excluir (integridade referencial).
        Consulta::query()
            ->where('execucao_formulario_id', $execucao->id)
            ->update(['execucao_formulario_id' => null]);

        $execucao->delete();
    }

    public function atualizar(array $data, ?string $especialidade, string $userRole): ExecucaoFormulario
    {
        $execucao = ExecucaoFormulario::find($data['id']);

        if ($execucao === null) {
            throw new ExecucaoFormularioNotFoundException;
        }

        if ($execucao->is_liberado) {
            throw new ExecucaoFormularioNotFoundException('Execução de formulário liberada não aceita alterações.');
        }

        $formulario = Formulario::find($data['formularioId']);

        if ($formulario === null) {
            throw new FormularioNotFoundException;
        }

        if ($especialidade !== null && $userRole !== 'ACADEMICO') {
            if ($formulario->especialidade?->value !== $especialidade) {
                throw new ExecucaoNoAllowedOperationException;
            }
        }

        $execucao->respostas = $data['respostas'] ?? [];
        $execucao->consulta_id = $data['idConsulta'];
        $execucao->formulario_id = $formulario->id;
        $execucao->preenchimento_completo = $data['preenchimentoCompleto'] ?? false;
        $execucao->save();

        return $execucao;
    }

    /**
     * Execuções completas e ainda não liberadas (usada pela tarefa agendada).
     *
     * @return Collection<int, ExecucaoFormulario>
     */
    public function listarExecucaoNaoLiberada(): Collection
    {
        return ExecucaoFormulario::query()
            ->with(self::RELACOES)
            ->where('is_liberado', false)
            ->where('preenchimento_completo', true)
            ->get();
    }

    private function validarEspecialidade(Formulario $formulario, ?string $especialidade, string $userRole): void
    {
        if ($especialidade === null || $userRole === 'ACADEMICO') {
            return;
        }

        try {
            $especialidadeEnum = Especialidade::from($especialidade);
        } catch (\ValueError) {
            throw new IllegalOperationFormException;
        }

        if ($formulario->especialidade !== $especialidadeEnum
            || $formulario->especialidade === Especialidade::NENHUMA) {
            throw new IllegalOperationFormException;
        }
    }
}
