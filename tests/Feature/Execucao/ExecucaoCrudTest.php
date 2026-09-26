<?php

namespace Tests\Feature\Execucao;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use App\Enums\Status;
use App\Models\Consulta;
use App\Models\ExecucaoFormulario;
use App\Models\Formulario;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExecucaoCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Formulario, 2: Consulta, 3: string}
     */
    private function cenario(
        Especialidade $especialidade = Especialidade::GINECOLOGIA,
        Status $status = Status::PENDENTE,
    ): array {
        $medico = User::factory()->medico()->create(['especialidade' => $especialidade]);
        $paciente = Paciente::factory()->create();
        $formulario = Formulario::factory()->create([
            'especialidade' => $especialidade,
            'medico_id' => $medico->id,
        ]);
        $consulta = Consulta::factory()->create([
            'paciente_id' => $paciente->id,
            'medico_id' => $medico->id,
            'status' => $status,
        ]);

        return [$medico, $formulario, $consulta, $medico->createToken('test')->plainTextToken];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(Consulta $consulta, Formulario $formulario, User $usuario, array $overrides = []): array
    {
        return array_merge([
            'idConsulta' => $consulta->id,
            'formularioId' => $formulario->id,
            'usuarioDTO' => ['id' => $usuario->id],
            'respostas' => [
                ['enunciado' => 'Fuma?', 'texto' => 'NÃO', 'perguntaId' => '1'],
            ],
            'isLiberado' => false,
            'preenchimentoCompleto' => false,
        ], $overrides);
    }

    public function test_salva_execucao_e_vincula_a_consulta(): void
    {
        [$medico, $formulario, $consulta, $token] = $this->cenario();

        $this->withToken($token)->postJson('/exec', $this->payload($consulta, $formulario, $medico))
            ->assertStatus(201)
            ->assertContent('');

        $execucao = ExecucaoFormulario::first();

        $this->assertNotNull($execucao);
        $this->assertDatabaseHas('execucoes_formulario', [
            'id' => $execucao->id,
            'consulta_id' => $consulta->id,
            'formulario_id' => $formulario->id,
            'usuario_id' => $medico->id,
        ]);

        $this->assertSame($execucao->id, $consulta->fresh()->execucao_formulario_id);
    }

    public function test_salvar_consulta_cancelada_retorna_400(): void
    {
        [$medico, $formulario, $consulta, $token] = $this->cenario(status: Status::CANCELADA);

        $this->withToken($token)->postJson('/exec', $this->payload($consulta, $formulario, $medico))
            ->assertStatus(400)
            ->assertJsonPath('message', 'Consulta is CANCELADA,exec is not allowed');
    }

    public function test_salvar_formulario_inexistente_retorna_404(): void
    {
        [$medico, $formulario, $consulta, $token] = $this->cenario();

        $this->withToken($token)->postJson('/exec', $this->payload($consulta, $formulario, $medico, [
            'formularioId' => 999999,
        ]))
            ->assertStatus(404)
            ->assertJsonPath('message', 'Formulario not found');
    }

    public function test_salvar_especialidade_diferente_retorna_403(): void
    {
        [$medico, , $consulta, $token] = $this->cenario(Especialidade::GINECOLOGIA);
        $outroFormulario = Formulario::factory()->create(['especialidade' => Especialidade::ONCOLOGIA]);

        $this->withToken($token)->postJson('/exec', $this->payload($consulta, $outroFormulario, $medico))
            ->assertStatus(403)
            ->assertJsonPath('message', 'Operation no  allowed');
    }

    public function test_valida_campos_obrigatorios(): void
    {
        [$medico, , , $token] = $this->cenario();

        $this->withToken($token)->postJson('/exec', [])
            ->assertStatus(400)
            ->assertJsonStructure([
                'errors' => ['idConsulta', 'formularioId', 'usuarioDTO', 'respostas'],
            ]);
    }

    public function test_liberar_conclui_a_consulta(): void
    {
        [$medico, $formulario, $consulta, $token] = $this->cenario();

        $execucao = ExecucaoFormulario::factory()->create([
            'consulta_id' => $consulta->id,
            'formulario_id' => $formulario->id,
            'usuario_id' => $medico->id,
            'is_liberado' => false,
            'preenchimento_completo' => false,
        ]);

        $this->withToken($token)->patchJson('/exec/'.$execucao->id)
            ->assertStatus(200);

        $this->assertDatabaseHas('execucoes_formulario', [
            'id' => $execucao->id,
            'is_liberado' => true,
            'preenchimento_completo' => true,
        ]);

        $this->assertSame(Status::CONCLUIDA, $consulta->fresh()->status);
    }

    public function test_academico_nao_pode_liberar(): void
    {
        $academico = User::factory()->create([
            'cargo' => Cargo::ACADEMICO,
            'especialidade' => Especialidade::NENHUMA,
        ]);
        $token = $academico->createToken('test')->plainTextToken;
        $execucao = ExecucaoFormulario::factory()->create();

        $this->withToken($token)->patchJson('/exec/'.$execucao->id)
            ->assertStatus(403)
            ->assertJsonPath('message', 'Operation no allowed');
    }

    public function test_liberar_especialidade_diferente_retorna_403(): void
    {
        [$medico] = $this->cenario(Especialidade::GINECOLOGIA);
        $token = $medico->createToken('test')->plainTextToken;

        $formulario = Formulario::factory()->create(['especialidade' => Especialidade::ONCOLOGIA]);

        $execucao = ExecucaoFormulario::factory()->create([
            'formulario_id' => $formulario->id,
            'usuario_id' => $medico->id,
        ]);

        $this->withToken($token)->patchJson('/exec/'.$execucao->id)
            ->assertStatus(403)
            ->assertJsonPath('message', 'Operation no allowed');
    }

    public function test_buscar_execucao(): void
    {
        [$medico, $formulario, $consulta] = $this->cenario();

        $execucao = ExecucaoFormulario::factory()->create([
            'consulta_id' => $consulta->id,
            'formulario_id' => $formulario->id,
            'usuario_id' => $medico->id,
        ]);

        $this->getJson('/exec/'.$execucao->id)
            ->assertStatus(200)
            ->assertJsonPath('id', $execucao->id)
            ->assertJsonPath('formulario.id', $formulario->id)
            ->assertJsonPath('usuarioDTO.id', $medico->id);

        $this->getJson('/exec/999999')
            ->assertStatus(404)
            ->assertJsonPath('message', 'ExecucaoFormulario not found');
    }

    public function test_atualizar_execucao_liberada_retorna_404(): void
    {
        [$medico, $formulario, $consulta, $token] = $this->cenario();

        $execucao = ExecucaoFormulario::factory()->create([
            'consulta_id' => $consulta->id,
            'formulario_id' => $formulario->id,
            'usuario_id' => $medico->id,
            'is_liberado' => true,
        ]);

        $this->withToken($token)->putJson('/exec/'.$execucao->id, $this->payload($consulta, $formulario, $medico))
            ->assertStatus(404)
            ->assertJsonPath('message', 'Execução de formulário liberada não aceita alterações.');
    }

    public function test_atualizar_execucao_nao_liberada(): void
    {
        [$medico, $formulario, $consulta, $token] = $this->cenario();

        $execucao = ExecucaoFormulario::factory()->create([
            'consulta_id' => $consulta->id,
            'formulario_id' => $formulario->id,
            'usuario_id' => $medico->id,
            'is_liberado' => false,
            'preenchimento_completo' => false,
        ]);

        $this->withToken($token)->putJson('/exec/'.$execucao->id, $this->payload($consulta, $formulario, $medico, [
            'respostas' => [['enunciado' => 'Fuma?', 'texto' => 'SIM', 'perguntaId' => '1']],
            'preenchimentoCompleto' => true,
        ]))->assertStatus(200);

        $this->assertDatabaseHas('execucoes_formulario', [
            'id' => $execucao->id,
            'preenchimento_completo' => true,
        ]);
    }

    public function test_deletar_execucao_retorna_201(): void
    {
        [$medico, , , $token] = $this->cenario();
        $execucao = ExecucaoFormulario::factory()->create(['usuario_id' => $medico->id]);

        $this->withToken($token)->deleteJson('/exec/'.$execucao->id)
            ->assertStatus(201);

        $this->assertDatabaseMissing('execucoes_formulario', ['id' => $execucao->id]);
    }

    public function test_recepcionista_nao_pode_deletar(): void
    {
        $recepcionista = User::factory()->create(['cargo' => Cargo::RECEPCIONISTA]);
        $token = $recepcionista->createToken('test')->plainTextToken;
        $execucao = ExecucaoFormulario::factory()->create();

        $this->withToken($token)->deleteJson('/exec/'.$execucao->id)
            ->assertStatus(403)
            ->assertJsonPath('message', 'Operation no  allowed');
    }

    public function test_listar_exige_especialidade_e_retorna_pagina(): void
    {
        $this->getJson('/exec?page=0&size=10')
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['especialidade']]);

        ExecucaoFormulario::factory()->create(['is_liberado' => false]);

        $this->getJson('/exec?especialidade=GINECOLOGIA&page=0&size=10')
            ->assertStatus(200)
            ->assertJsonStructure(['content', 'pageable', 'totalElements', 'number', 'sort'])
            ->assertJsonPath('totalElements', 1);
    }

    public function test_escrita_exige_autenticacao(): void
    {
        $this->postJson('/exec', [])->assertStatus(401);
    }
}
