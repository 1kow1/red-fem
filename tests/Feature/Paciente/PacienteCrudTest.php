<?php

namespace Tests\Feature\Paciente;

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

class PacienteCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nome' => 'Maria de Souza',
            'email' => 'maria@example.com',
            'telefone' => '11999998888',
            'dataDeNascimento' => '1990-01-01',
            'estadoCivil' => 'SOLTEIRA',
            'profissao' => 'Engenheira',
            'cidade' => 'São Paulo',
            'uf' => 'SP',
            'sexo' => 'F',
            'cpf' => '12345678900',
        ], $overrides);
    }

    public function test_cria_paciente_e_retorna_201_sem_corpo(): void
    {
        $this->postJson('/pacientes', $this->payload())
            ->assertStatus(201)
            ->assertContent('');

        $this->assertDatabaseHas('pacientes', [
            'cpf' => '12345678900',
            'nome' => 'Maria de Souza',
            'ativo' => true,
        ]);
    }

    public function test_cpf_duplicado_retorna_400(): void
    {
        Paciente::factory()->create(['cpf' => '12345678900']);

        $this->postJson('/pacientes', $this->payload(['email' => 'outro@example.com']))
            ->assertStatus(400)
            ->assertJsonPath('message', 'CPF já cadastrado')
            ->assertJsonPath('statusCode', 400);
    }

    public function test_valida_campos_obrigatorios(): void
    {
        $this->postJson('/pacientes', [])
            ->assertStatus(400)
            ->assertJsonStructure([
                'errors' => [
                    'nome', 'dataDeNascimento', 'estadoCivil', 'profissao',
                    'cidade', 'uf', 'sexo', 'cpf',
                ],
            ]);
    }

    public function test_limita_tamanho_de_nome_e_email(): void
    {
        // email com 254 caracteres (máximo da RFC 5321)
        // (rótulos de domínio curtos para continuar um e-mail válido)
        $email254 = str_repeat('a', 64).'@'.implode('.', [
            str_repeat('b', 60), str_repeat('c', 60), str_repeat('d', 60), str_repeat('e', 2),
        ]).'.com';
        $this->assertSame(254, strlen($email254));

        $this->postJson('/pacientes', $this->payload([
            'nome' => str_repeat('a', 100),
            'email' => $email254,
        ]))->assertStatus(201);

        $this->postJson('/pacientes', $this->payload([
            'cpf' => '98765432100',
            'nome' => str_repeat('a', 101),
            'email' => 'x'.$email254, // 255 caracteres
        ]))
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['nome', 'email']]);
    }

    public function test_busca_paciente_por_id_e_retorna_404_quando_inexistente(): void
    {
        $paciente = Paciente::factory()->create();

        $this->getJson('/pacientes/'.$paciente->id)
            ->assertStatus(200)
            ->assertJsonPath('id', $paciente->id)
            ->assertJsonPath('nome', $paciente->nome)
            ->assertJsonPath('cpf', $paciente->cpf);

        $this->getJson('/pacientes/999999')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Patient not found');
    }

    public function test_atualiza_preservando_ativo_e_propagando_nome_para_consultas(): void
    {
        $paciente = Paciente::factory()->create(['nome' => 'Nome Antigo', 'ativo' => false]);

        Consulta::create([
            'paciente_id' => $paciente->id,
            'paciente_nome' => 'Nome Antigo',
            'data_hora' => now(),
            'tipo_consulta' => 'PRIMEIRA_CONSULTA',
            'ativo' => true,
            'status' => Status::PENDENTE,
        ]);

        $this->putJson('/pacientes/'.$paciente->id, $this->payload([
            'nome' => 'Nome Novo',
            'cpf' => $paciente->cpf,
        ]))
            ->assertStatus(200)
            ->assertJsonPath('nome', 'Nome Novo')
            ->assertJsonPath('ativo', false);

        $this->assertDatabaseHas('consultas', [
            'paciente_id' => $paciente->id,
            'paciente_nome' => 'Nome Novo',
        ]);
    }

    public function test_alterna_ativo(): void
    {
        $paciente = Paciente::factory()->create(['ativo' => true]);

        $this->patchJson('/pacientes', ['id' => $paciente->id])
            ->assertStatus(200)
            ->assertContent('"Paciente atualizado com sucesso"');

        $this->assertDatabaseHas('pacientes', ['id' => $paciente->id, 'ativo' => false]);
    }

    public function test_listar_retorna_pagina_no_formato_do_spring(): void
    {
        Paciente::factory()->count(3)->create();

        $this->getJson('/pacientes/listar?page=0&size=2')
            ->assertStatus(200)
            ->assertJsonStructure([
                'content', 'pageable', 'last', 'totalPages', 'totalElements',
                'size', 'number', 'sort', 'first', 'numberOfElements', 'empty',
            ])
            ->assertJsonPath('number', 0)
            ->assertJsonPath('size', 2)
            ->assertJsonPath('totalElements', 3)
            ->assertJsonCount(2, 'content');
    }

    public function test_busca_com_filtros_incluindo_parametros_repetidos(): void
    {
        Paciente::factory()->create(['cidade' => 'Curitiba', 'sexo' => 'F', 'nome' => 'Ana', 'email' => 'ana@example.com', 'profissao' => 'Medica']);
        Paciente::factory()->create(['cidade' => 'Recife', 'sexo' => 'M', 'nome' => 'Bruno', 'email' => 'bruno@example.com', 'profissao' => 'Professor']);
        Paciente::factory()->create(['cidade' => 'Curitiba', 'sexo' => 'M', 'nome' => 'Carlos', 'email' => 'carlos@example.com', 'profissao' => 'Motorista']);

        // Filtro de lista repetido no formato do Spring.
        $this->getJson('/pacientes/buscar?cidades=Curitiba')
            ->assertStatus(200)
            ->assertJsonPath('totalElements', 2);

        $this->getJson('/pacientes/buscar?sexos=F&sexos=M&cidades=Curitiba')
            ->assertStatus(200)
            ->assertJsonPath('totalElements', 2);

        $this->getJson('/pacientes/buscar?buscaGenerica=Ana')
            ->assertStatus(200)
            ->assertJsonPath('totalElements', 1)
            ->assertJsonPath('content.0.nome', 'Ana');
    }

    public function test_serializa_consultas_com_enunciado_preenchido(): void
    {
        $medico = User::factory()->medico()->create();

        $pergunta = Pergunta::create([
            'enunciado' => 'Você fuma?',
            'tipo' => TipoPergunta::DICOTOMICA,
            'alternativas' => [
                ['texto' => 'SIM', 'posicao' => 1],
                ['texto' => 'NÃO', 'posicao' => 2],
            ],
        ]);

        $formulario = Formulario::create([
            'versao' => 1,
            'liberado_para_uso' => false,
            'ativo' => true,
            'titulo' => 'Anamnese Teste',
            'especialidade' => Especialidade::GINECOLOGIA,
            'medico_id' => $medico->id,
            'formulario_perguntas' => [
                ['perguntaId' => $pergunta->id, 'posicao' => 1],
            ],
        ]);

        $paciente = Paciente::factory()->create(['nome' => 'Paciente Nested']);

        $consulta = Consulta::create([
            'paciente_id' => $paciente->id,
            'medico_id' => $medico->id,
            'paciente_nome' => $paciente->nome,
            'data_hora' => now(),
            'tipo_consulta' => 'PRIMEIRA_CONSULTA',
            'ativo' => true,
            'status' => Status::PENDENTE,
        ]);

        $execucao = ExecucaoFormulario::create([
            'consulta_id' => $consulta->id,
            'formulario_id' => $formulario->id,
            'usuario_id' => $medico->id,
            'data_hora' => now(),
            'respostas' => [
                ['enunciado' => null, 'texto' => 'NÃO', 'perguntaId' => (string) $pergunta->id],
            ],
            'is_liberado' => false,
            'liberado_pelo_sistema' => false,
            'preenchimento_completo' => true,
        ]);

        $consulta->execucao_formulario_id = $execucao->id;
        $consulta->save();

        $this->getJson('/pacientes/'.$paciente->id)
            ->assertStatus(200)
            ->assertJsonPath('consultas.0.patientId', $paciente->id)
            ->assertJsonPath('consultas.0.pacienteNome', 'Paciente Nested')
            ->assertJsonPath('consultas.0.status', 'PENDENTE')
            // enunciado preenchido a partir da tabela de perguntas
            ->assertJsonPath('consultas.0.execucaoFormulario.respostas.0.enunciado', 'Você fuma?')
            ->assertJsonPath('consultas.0.execucaoFormulario.formulario.titulo', 'Anamnese Teste')
            ->assertJsonPath('consultas.0.execucaoFormulario.formulario.perguntas.0.id', $pergunta->id)
            ->assertJsonPath('consultas.0.execucaoFormulario.formulario.perguntas.0.posicao', 1);
    }
}
