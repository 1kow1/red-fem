<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_registra_usuario_e_retorna_token(): void
    {
        $response = $this->postJson('/register', [
            'nome' => 'Ana Silva',
            'email' => 'ana@example.com',
            'senha' => 'Senha@123',
            'cargo' => 'ACADEMICO',
            'telefone' => '11999998888',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('nome', 'Ana Silva')
            ->assertJsonPath('email', 'ana@example.com')
            ->assertJsonPath('cargo', 'ACADEMICO')
            ->assertJsonPath('ativo', true)
            ->assertJsonPath('message', 'Usuário registrado com sucesso!')
            ->assertJsonStructure(['id', 'token', 'dataCriacao']);

        $this->assertNotEmpty($response->json('token'));

        $this->assertDatabaseHas('users', [
            'email' => 'ana@example.com',
            'cargo' => 'ACADEMICO',
            'temporary_password' => false,
        ]);
    }

    public function test_nao_permite_email_duplicado(): void
    {
        User::factory()->create(['email' => 'dup@example.com']);

        $this->postJson('/register', [
            'nome' => 'Outra Pessoa',
            'email' => 'dup@example.com',
            'senha' => 'Senha@123',
            'cargo' => 'ACADEMICO',
        ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Email already exists')
            ->assertJsonPath('statusCode', 409);
    }

    public function test_valida_campos_obrigatorios(): void
    {
        $this->postJson('/register', [])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['nome', 'email', 'senha', 'cargo']]);
    }

    public function test_medico_exige_crm_e_especialidade(): void
    {
        $this->postJson('/register', [
            'nome' => 'Dr. House',
            'email' => 'house@example.com',
            'senha' => 'Senha@123',
            'cargo' => 'MEDICO',
        ])
            ->assertStatus(400)
            ->assertJsonPath('errors.crm', 'CRM is mandatory for doctors')
            ->assertJsonPath('errors.especialidade', 'Especialidade cannot be null');
    }

    public function test_senha_fraca_e_rejeitada(): void
    {
        $this->postJson('/register', [
            'nome' => 'Ana Silva',
            'email' => 'ana2@example.com',
            'senha' => '123',
            'cargo' => 'ACADEMICO',
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['senha']]);
    }
}
