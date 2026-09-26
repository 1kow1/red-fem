<?php

namespace Tests\Feature\Formulario;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use App\Models\Formulario;
use App\Models\Pergunta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormularioCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: string}
     */
    private function medicoAutenticado(Especialidade $especialidade = Especialidade::GINECOLOGIA): array
    {
        $user = User::factory()->medico()->create(['especialidade' => $especialidade]);

        return [$user, $user->createToken('test')->plainTextToken];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'titulo' => 'Formulário Teste',
            'descricao' => 'Descrição',
            'especialidade' => 'GINECOLOGIA',
            'liberadoParaUso' => false,
            'perguntas' => [
                [
                    'id' => null,
                    'isNova' => true,
                    'enunciado' => 'Fuma?',
                    'tipo' => 'DICOTOMICA',
                    'posicao' => 1,
                    'alternativas' => [
                        ['texto' => 'SIM', 'posicao' => 1],
                        ['texto' => 'NÃO', 'posicao' => 2],
                    ],
                ],
                [
                    'id' => null,
                    'isNova' => true,
                    'enunciado' => 'História atual',
                    'tipo' => 'TEXTUAL',
                    'posicao' => 2,
                    'alternativas' => [],
                ],
            ],
        ], $overrides);
    }

    public function test_cria_formulario_novo_com_versao_1(): void
    {
        [$medico, $token] = $this->medicoAutenticado();

        $this->withToken($token)->postJson('/form', $this->payload())
            ->assertStatus(201)
            ->assertContent('');

        $this->assertDatabaseHas('formularios', [
            'titulo' => 'Formulário Teste',
            'versao' => 1,
            'ativo' => true,
            'liberado_para_uso' => false,
            'especialidade' => 'GINECOLOGIA',
            'medico_id' => $medico->id,
        ]);

        $this->assertDatabaseCount('perguntas', 2);

        $formulario = Formulario::first();
        $this->assertCount(2, $formulario->formulario_perguntas);
        $this->assertNotNull($formulario->formulario_perguntas[0]['perguntaId']);

        $this->getJson('/form/'.$formulario->id)
            ->assertStatus(200)
            ->assertJsonPath('titulo', 'Formulário Teste')
            ->assertJsonPath('versao', 1)
            ->assertJsonPath('perguntas.0.posicao', 1)
            ->assertJsonPath('perguntas.1.enunciado', 'História atual')
            ->assertJsonPath('medico.id', $medico->id);
    }

    public function test_nova_versao_incrementa_desativa_antiga_e_reutiliza_perguntas(): void
    {
        [$medico, $token] = $this->medicoAutenticado();

        $pergunta = Pergunta::factory()->create();

        $antigo = Formulario::factory()->create([
            'medico_id' => $medico->id,
            'especialidade' => Especialidade::GINECOLOGIA,
            'versao' => 1,
            'ativo' => true,
            'formulario_perguntas' => [['perguntaId' => $pergunta->id, 'posicao' => 1]],
        ]);

        $this->withToken($token)->postJson('/form', [
            'id' => null,
            'idFormularioVersaoAntiga' => $antigo->id,
            'versao' => 1,
            'titulo' => 'Formulário Teste',
            'descricao' => 'Descrição',
            'especialidade' => 'GINECOLOGIA',
            'liberadoParaUso' => false,
            'perguntas' => [
                ['id' => $pergunta->id, 'isNova' => false, 'enunciado' => $pergunta->enunciado, 'tipo' => 'TEXTUAL', 'posicao' => 1, 'alternativas' => []],
            ],
        ])->assertStatus(201);

        $novo = Formulario::where('formulario_pai_id', $antigo->id)->first();

        $this->assertNotNull($novo);
        $this->assertSame(2, $novo->versao);
        $this->assertFalse($antigo->fresh()->ativo);
        // nenhuma pergunta nova foi criada (a existente foi reutilizada)
        $this->assertDatabaseCount('perguntas', 1);
        $this->assertSame($pergunta->id, $novo->formulario_perguntas[0]['perguntaId']);
    }

    public function test_nova_versao_liberada_deslibera_a_anterior(): void
    {
        [$medico, $token] = $this->medicoAutenticado();

        $antigo = Formulario::factory()->create([
            'medico_id' => $medico->id,
            'especialidade' => Especialidade::GINECOLOGIA,
            'versao' => 3,
            'ativo' => true,
            'liberado_para_uso' => true,
            'formulario_perguntas' => [],
        ]);

        $this->withToken($token)->postJson('/form', $this->payload([
            'id' => null,
            'idFormularioVersaoAntiga' => $antigo->id,
            'versao' => 3,
            'liberadoParaUso' => true,
        ]))->assertStatus(201);

        $this->assertFalse($antigo->fresh()->ativo);
        $this->assertFalse($antigo->fresh()->liberado_para_uso);

        $novo = Formulario::where('formulario_pai_id', $antigo->id)->first();
        $this->assertSame(4, $novo->versao);
        $this->assertTrue($novo->liberado_para_uso);
    }

    public function test_nao_permite_alterar_formulario_liberado(): void
    {
        [$medico, $token] = $this->medicoAutenticado();

        $formulario = Formulario::factory()->create([
            'medico_id' => $medico->id,
            'especialidade' => Especialidade::GINECOLOGIA,
            'liberado_para_uso' => true,
        ]);

        $this->withToken($token)->postJson('/form', $this->payload(['id' => $formulario->id]))
            ->assertStatus(401)
            ->assertJsonPath('message', 'Operation no allowed,formulario cannot be changed')
            ->assertJsonPath('statusCode', 401);
    }

    public function test_especialidade_diferente_retorna_403(): void
    {
        [$medico, $token] = $this->medicoAutenticado(Especialidade::GINECOLOGIA);

        $formulario = Formulario::factory()->create([
            'medico_id' => $medico->id,
            'especialidade' => Especialidade::ONCOLOGIA,
            'liberado_para_uso' => false,
        ]);

        $this->withToken($token)->postJson('/form', $this->payload([
            'id' => $formulario->id,
            'especialidade' => 'ONCOLOGIA',
        ]))
            ->assertStatus(403)
            ->assertJsonPath('message', 'Operation no  allowed')
            ->assertJsonPath('statusCode', 403);
    }

    public function test_academico_pode_qualquer_especialidade(): void
    {
        $academico = User::factory()->create([
            'cargo' => Cargo::ACADEMICO,
            'especialidade' => Especialidade::NENHUMA,
        ]);
        $token = $academico->createToken('test')->plainTextToken;

        $formulario = Formulario::factory()->create([
            'especialidade' => Especialidade::ONCOLOGIA,
            'liberado_para_uso' => false,
        ]);

        $this->withToken($token)->postJson('/form', $this->payload([
            'id' => $formulario->id,
            'especialidade' => 'ONCOLOGIA',
        ]))->assertStatus(201);
    }

    public function test_buscar_formulario_inexistente_retorna_404(): void
    {
        $this->getJson('/form/999999')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Formulário não encontrado');
    }

    public function test_listar_ordena_por_versao_desc_e_vazio_retorna_corpo_vazio(): void
    {
        $medico = User::factory()->medico()->create();
        Formulario::factory()->create(['medico_id' => $medico->id, 'versao' => 1, 'liberado_para_uso' => false]);
        $v2 = Formulario::factory()->create(['medico_id' => $medico->id, 'versao' => 2, 'liberado_para_uso' => false]);

        $this->getJson('/form?page=0&size=10')
            ->assertStatus(200)
            ->assertJsonPath('totalElements', 2)
            ->assertJsonPath('content.0.id', $v2->id);

        Formulario::query()->delete();

        $this->getJson('/form?page=0&size=10')
            ->assertStatus(200)
            ->assertContent('');
    }

    public function test_buscar_com_filtros(): void
    {
        Formulario::factory()->create(['especialidade' => Especialidade::GINECOLOGIA, 'titulo' => 'Anamnese Gineco']);
        Formulario::factory()->create(['especialidade' => Especialidade::ONCOLOGIA, 'titulo' => 'Anamnese Onco']);

        $this->getJson('/form/buscar?especialidades=GINECOLOGIA')
            ->assertStatus(200)->assertJsonPath('totalElements', 1);

        $this->getJson('/form/buscar?titulos=Anamnese%20Onco')
            ->assertStatus(200)->assertJsonPath('totalElements', 1);

        $this->getJson('/form/buscar?buscaGenerica=Gineco')
            ->assertStatus(200)->assertJsonPath('totalElements', 1);
    }

    public function test_liberar_para_uso(): void
    {
        [$medico, $token] = $this->medicoAutenticado(Especialidade::GINECOLOGIA);

        $formulario = Formulario::factory()->create([
            'medico_id' => $medico->id,
            'especialidade' => Especialidade::GINECOLOGIA,
            'liberado_para_uso' => false,
        ]);

        $this->withToken($token)->patchJson('/form/'.$formulario->id.'/liberado-para-uso?liberadoParaUso=true')
            ->assertStatus(200);

        $this->assertTrue($formulario->fresh()->liberado_para_uso);

        $this->withToken($token)->patchJson('/form/'.$formulario->id.'/liberado-para-uso?liberadoParaUso=false')
            ->assertStatus(400)
            ->assertJsonPath('message', 'Formulário já liberado não pode ser bloqueado');

        $outro = Formulario::factory()->create([
            'especialidade' => Especialidade::ONCOLOGIA,
            'liberado_para_uso' => false,
        ]);

        $this->withToken($token)->patchJson('/form/'.$outro->id.'/liberado-para-uso?liberadoParaUso=true')
            ->assertStatus(403)
            ->assertJsonPath('message', 'Operação não permitida para esta especialidade');
    }

    public function test_toggle_desativa_mas_nao_reativa(): void
    {
        $formulario = Formulario::factory()->create(['ativo' => true]);

        $this->patchJson('/form/'.$formulario->id.'/toggle')->assertStatus(200);
        $this->assertFalse($formulario->fresh()->ativo);

        $this->patchJson('/form/'.$formulario->id.'/toggle')
            ->assertStatus(400)
            ->assertJsonPath('message', 'Não é permitido reativar um formulário inativo');
    }

    public function test_valida_campos_obrigatorios(): void
    {
        [$medico, $token] = $this->medicoAutenticado();

        $this->withToken($token)->postJson('/form', [])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['titulo', 'especialidade', 'perguntas']]);
    }

    public function test_post_form_exige_autenticacao(): void
    {
        $this->postJson('/form', $this->payload())->assertStatus(401);
    }
}
