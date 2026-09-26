<?php

namespace Tests\Feature\Servicos;

use App\Enums\Status;
use App\Models\Consulta;
use App\Models\ExecucaoFormulario;
use App\Models\Paciente;
use App\Services\TarefaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarefaServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_libera_execucoes_completas_e_conclui_consulta(): void
    {
        $paciente = Paciente::factory()->create();
        $consulta = Consulta::factory()->create([
            'paciente_id' => $paciente->id,
            'status' => Status::PENDENTE,
        ]);

        $execucao = ExecucaoFormulario::factory()->create([
            'consulta_id' => $consulta->id,
            'preenchimento_completo' => true,
            'is_liberado' => false,
            'liberado_pelo_sistema' => false,
        ]);

        // Execução incompleta não deve ser liberada.
        $incompleta = ExecucaoFormulario::factory()->create([
            'preenchimento_completo' => false,
            'is_liberado' => false,
        ]);

        $total = app(TarefaService::class)->liberarExecucaoFormulario();

        $this->assertSame(1, $total);

        $this->assertDatabaseHas('execucoes_formulario', [
            'id' => $execucao->id,
            'is_liberado' => true,
            'liberado_pelo_sistema' => true,
        ]);

        $this->assertDatabaseHas('execucoes_formulario', [
            'id' => $incompleta->id,
            'is_liberado' => false,
        ]);

        $consulta->refresh();
        $this->assertSame(Status::CONCLUIDA, $consulta->status);
        $this->assertSame($execucao->id, $consulta->execucao_formulario_id);
    }
}
