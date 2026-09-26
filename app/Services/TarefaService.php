<?php

namespace App\Services;

use App\Enums\Status;

/**
 * Equivalente a org.redefem.anamnese.services.TarefaService.
 *
 * Libera as execuções completas e ainda não liberadas, marcando
 * `liberadoPeloSistema` e concluindo a consulta associada.
 *
 * Diferença em relação ao Spring: o original rodava a cada 60 segundos
 * (`@Scheduled(fixedDelay = 60000)`). Por decisão de negócio, na migração a
 * tarefa roda diariamente à meia-noite (agendada em routes/console.php).
 */
class TarefaService
{
    public function __construct(private readonly ExecucaoFormularioService $execucaoService) {}

    /**
     * @return int quantidade de execuções liberadas
     */
    public function liberarExecucaoFormulario(): int
    {
        $liberadas = 0;

        foreach ($this->execucaoService->listarExecucaoNaoLiberada() as $execucao) {
            $consulta = $execucao->consulta;

            // O original abortava a tarefa se a consulta não existisse; aqui
            // pulamos o registro inválido para não interromper o processamento.
            if ($consulta === null) {
                continue;
            }

            $execucao->liberado_pelo_sistema = true;
            $execucao->is_liberado = true;

            $consulta->status = Status::CONCLUIDA;
            $consulta->execucao_formulario_id = $execucao->id;

            $consulta->save();
            $execucao->save();

            $liberadas++;
        }

        return $liberadas;
    }
}
