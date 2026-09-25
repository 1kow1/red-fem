<?php

namespace Tests\Feature\Auth;

use App\Enums\Cargo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'joao@example.com',
            'password' => Hash::make('Senha@123'),
            'cargo' => Cargo::ADMINISTRADOR,
            'ativo' => true,
        ], $overrides));
    }

    public function test_login_com_sucesso_retorna_token(): void
    {
        $this->usuario();

        $response = $this->postJson('/login', [
            'email' => 'joao@example.com',
            'senha' => 'Senha@123',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('email', 'joao@example.com')
            ->assertJsonPath('cargo', 'ADMINISTRADOR')
            ->assertJsonPath('message', 'Login bem-sucedido!')
            ->assertJsonStructure(['token', 'id', 'nome']);

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_senha_invalida_retorna_400(): void
    {
        $this->usuario();

        $this->postJson('/login', [
            'email' => 'joao@example.com',
            'senha' => 'senha-errada',
        ])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Invalid password')
            ->assertJsonPath('statusCode', 400);
    }

    public function test_email_inexistente_retorna_409(): void
    {
        $this->postJson('/login', [
            'email' => 'naoexiste@example.com',
            'senha' => 'Senha@123',
        ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Invalid email,user not found')
            ->assertJsonPath('statusCode', 409);
    }

    public function test_usuario_inativo_retorna_409(): void
    {
        $this->usuario(['ativo' => false]);

        $this->postJson('/login', [
            'email' => 'joao@example.com',
            'senha' => 'Senha@123',
        ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'User account is disabled');
    }

    public function test_senha_e_obrigatoria(): void
    {
        $this->postJson('/login', ['email' => 'joao@example.com'])
            ->assertStatus(400)
            ->assertJsonPath('errors.senha', 'Senha is mandatory');
    }
}
