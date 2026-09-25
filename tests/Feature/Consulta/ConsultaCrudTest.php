<?php

namespace Tests\Feature\Consulta;

use App\Enums\Especialidade;
use App\Enums\Status;
use App\Enums\TipoPergunta;
use App\Models\Consulta;
use App\Models\ExecucaoFormulario;
use App\Models\Formulario;
use App\Models\Paciente;
use App\Models\Pergunta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsultaCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Paciente $paciente, User $medico, array $overrides = []): array
    {
        return array_merge([
            'patientId' => $paciente->id,
            'medicoId' => $medico->id,
            'dataHora' => '2026-01-15T14:30:00-03:00',
            'tipoConsulta' => 'PRIMEIRA_CONSULTA',
        ], $overrides);
    }

    public function test_cria_consulta_e_retorna_201_sem_corpo(): void
    {
        $paciente = Paciente::factory()->create(['nome' => 'Maria']);
        $medico = User::factory()->medico()->create();

        $this->postJson('/consultas', $this->payload($paciente, $medico))
            ->assertStatus(201)
            ->assertContent('');

        $this->assertDatabaseHas('consultas', [
            'paciente_id' => $paciente->id,
            'medico_id' => $medico->id,
            'paciente_nome' => 'Maria',
            'tipo_consulta' => 'PRIMEIRA_CONSULTA',
            'status' => Status::PENDENTE->value,
            'ativo' => true,
        ]);
    }

    public function test_paciente_inexistente_retorna_404(): void
    {
        $medico = User::factory()->medico()->create();

        $this->postJson('/consultas', [
            'patientId' => 999999,
            'medicoId' => $medico->id,
            'dataHora' => '2026-01-15T14:30:00-03:00',
            'tipoConsulta' => 'PRIMEIRA_CONSULTA',
        ])
            ->assertStatus(404)
            ->assertJsonPath('message', 'Patient not found');
    }

    public function test_medico_inexistente_retorna_404(): void
    {
        $paciente = Paciente::factory()->create();

        $this->postJson('/consultas', [
            'patientId' => $paciente->id,
            'medicoId' => 999999,
            'dataHora' => '2026-01-15T14:30:00-03:00',
            'tipoConsulta' => 'PRIMEIRA_CONSULTA',
        ])
            ->assertStatus(404)
            ->assertJsonPath('message', 'User not found');
    }

    public function test_valida_campos_obrigatorios(): void
    {
        $this->postJson('/consultas', [])
            ->assertStatus(400)
            ->assertJsonStructure([
                'errors' => ['patientId', 'medicoId', 'dataHora', 'tipoConsulta'],
            ]);
    }

    public function test_atualiza_consulta_preservando_status(): void
    {
        $paciente = Paciente::factory()->create();
        $medico = User::factory()->medico()->create();

        $consulta = Consulta::factory()->create([
            'paciente_id' => $paciente->id,
            'medico_id' => $medico->id,
            'status' => Status::CONCLUIDA,
        ]);

        $novoPaciente = Paciente::factory()->create(['nome' => 'Paciente Novo']);
        $novoMedico = User::factory()->medico()->create();

        $this->putJson('/consultas/'.$consulta->id, [
            'patientId' => $novoPaciente->id,
            'medicoId' => $novoMedico->id,
            'dataHora' => '2026-02-20T09:00:00-03:00',
            'tipoConsulta' => 'RETORNO',
            'ativo' => false,
        ])
            ->assertStatus(200)
            ->assertJsonPath('patientId', $novoPaciente->id)
            ->assertJsonPath('pacienteNome', 'Paciente Novo')
            ->assertJsonPath('tipoConsulta', 'RETORNO')
            ->assertJsonPath('ativo', false)
            // status preservado, não alterado pelo PUT
            ->assertJsonPath('status', Status::CONCLUIDA->value);

        $this->assertDatabaseHas('consultas', [
            'id' => $consulta->id,
            'paciente_id' => $novoPaciente->id,
            'medico_id' => $novoMedico->id,
            'tipo_consulta' => 'RETORNO',
            'ativo' => false,
            'status' => Status::CONCLUIDA->value,
        ]);
    }

    public function test_cancelar_retorna_204_e_atualiza_status(): void
    {
        $consulta = Consulta::factory()->create();

        $this->patchJson('/consultas/'.$consulta->id)
            ->assertStatus(204)
            ->assertContent('');

        $this->assertDatabaseHas('consultas', [
            'id' => $consulta->id,
            'status' => Status::CANCELADA->value,
            'ativo' => false,
        ]);
    }

    public function test_busca_consulta_inexistente_retorna_404(): void
    {
        $this->getJson('/consultas/999999')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Consulta not found');
    }

    public function test_listar_ordena_por_data_hora_ascendente_no_formato_do_spring(): void
    {
        $paciente = Paciente::factory()->create();
        $primeira = Consulta::factory()->create([
            'paciente_id' => $paciente->id,
            'data_hora' => '2026-01-01 10:00:00',
        ]);
        Consulta::factory()->create([
            'paciente_id' => $paciente->id,
            'data_hora' => '2026-03-01 10:00:00',
        ]);

        $this->getJson('/consultas/listar?page=0&size=10')
            ->assertStatus(200)
            ->assertJsonStructure(['content', 'pageable', 'totalElements', 'number', 'sort'])
            ->assertJsonPath('totalElements', 2)
            ->assertJsonPath('content.0.id', $primeira->id);
    }

    public function test_busca_com_filtros(): void
    {
        $gineco = User::factory()->medico()->create(['especialidade' => Especialidade::GINECOLOGIA]);
        $onco = User::factory()->medico()->create(['especialidade' => Especialidade::ONCOLOGIA]);
        $paciente = Paciente::factory()->create(['nome' => 'Joana']);

        $concluida = Consulta::factory()->create([
            'paciente_id' => $paciente->id,
            'medico_id' => $gineco->id,
            'paciente_nome' => 'Joana',
            'tipo_consulta' => 'RETORNO',
            'status' => Status::CONCLUIDA,
            'data_hora' => '2026-01-10 10:00:00',
        ]);

        Consulta::factory()->create([
            'paciente_id' => $paciente->id,
            'medico_id' => $onco->id,
            'paciente_nome' => 'Joana',
            'tipo_consulta' => 'PRIMEIRA_CONSULTA',
            'status' => Status::PENDENTE,
            'data_hora' => '2026-05-10 10:00:00',
        ]);

        $this->getJson('/consultas/buscar?status=CONCLUIDA')
            ->assertStatus(200)->assertJsonPath('totalElements', 1);

        $this->getJson('/consultas/buscar?tiposConsulta=RETORNO')
            ->assertStatus(200)->assertJsonPath('totalElements', 1)
            ->assertJsonPath('content.0.id', $concluida->id);

        $this->getJson('/consultas/buscar?pacienteIds='.$paciente->id.'&medicoIds='.$gineco->id)
            ->assertStatus(200)->assertJsonPath('totalElements', 1);

        $this->getJson('/consultas/buscar?especialidades=GINECOLOGIA')
            ->assertStatus(200)->assertJsonPath('totalElements', 1)
            ->assertJsonPath('content.0.id', $concluida->id);

        $this->getJson('/consultas/buscar?dataInicio=2026-01-01&dataFim=2026-01-31')
            ->assertStatus(200)->assertJsonPath('totalElements', 1);

        $this->getJson('/consultas/buscar?buscaGenerica=RETORNO')
            ->assertStatus(200)->assertJsonPath('totalElements', 1);
    }

    public function test_serializa_execucao_e_formulario_aninhados(): void
    {
        $medico = User::factory()->medico()->create();
        $paciente = Paciente::factory()->create();

        $pergunta = Pergunta::create([
            'enunciado' => 'Já teve alguma cirurgia?',
            'tipo' => TipoPergunta::DICOTOMICA,
            'alternativas' => [['texto' => 'SIM', 'posicao' => 1], ['texto' => 'NÃO', 'posicao' => 2]],
        ]);

        $formulario = Formulario::create([
            'versao' => 1,
            'ativo' => true,
            'titulo' => 'Anamnese Consulta',
            'especialidade' => Especialidade::GINECOLOGIA,
            'medico_id' => $medico->id,
            'formulario_perguntas' => [['perguntaId' => $pergunta->id, 'posicao' => 1]],
        ]);

        $consulta = Consulta::factory()->create([
            'paciente_id' => $paciente->id,
            'medico_id' => $medico->id,
        ]);

        $execucao = ExecucaoFormulario::create([
            'consulta_id' => $consulta->id,
            'formulario_id' => $formulario->id,
            'usuario_id' => $medico->id,
            'data_hora' => now(),
            'respostas' => [['enunciado' => null, 'texto' => 'NÃO', 'perguntaId' => (string) $pergunta->id]],
            'preenchimento_completo' => true,
        ]);

        $consulta->execucao_formulario_id = $execucao->id;
        $consulta->save();

        $this->getJson('/consultas/'.$consulta->id)
            ->assertStatus(200)
            ->assertJsonPath('execucaoFormulario.id', $execucao->id)
            ->assertJsonPath('execucaoFormulario.formulario.titulo', 'Anamnese Consulta')
            ->assertJsonPath('execucaoFormulario.formulario.perguntas.0.id', $pergunta->id)
            ->assertJsonPath('execucaoFormulario.formulario.perguntas.0.posicao', 1);
    }
}
