<?php

namespace Tests\Feature\Auth;

use App\Enums\Cargo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MeTest extends TestCase
{
    use RefreshDatabase;

    private function usuarioAutenticado(array $overrides = []): array
    {
        $user = User::factory()->create(array_merge([
            'nome' => 'João Original',
            'email' => 'joao@example.com',
            'password' => Hash::make('Senha@123'),
            'cargo' => Cargo::MEDICO,
            'especialidade' => 'GINECOLOGIA',
            'crm' => 'CRM-1',
        ], $overrides));

        return [$user, $user->createToken('test')->plainTextToken];
    }

    public function test_me_requer_autenticacao(): void
    {
        $this->getJson('/login/me')
            ->assertStatus(401)
            ->assertJsonPath('message', 'User not authenticated')
            ->assertJsonPath('statusCode', 401);
    }

    public function test_me_retorna_usuario_autenticado(): void
    {
        [$user, $token] = $this->usuarioAutenticado();

        $this->withToken($token)->getJson('/login/me')
            ->assertStatus(200)
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', 'joao@example.com')
            ->assertJsonPath('cargo', 'MEDICO')
            ->assertJsonPath('especialidade', 'GINECOLOGIA');
    }

    public function test_atualiza_proprio_perfil(): void
    {
        [$user, $token] = $this->usuarioAutenticado();

        $this->withToken($token)->putJson('/login/me', [
            'nome' => 'João Atualizado',
            'email' => 'joao.novo@example.com',
            'telefone' => '11912345678',
        ])
            ->assertStatus(200)
            ->assertJsonPath('nome', 'João Atualizado')
            ->assertJsonPath('email', 'joao.novo@example.com')
            ->assertJsonPath('telefone', '11912345678');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'joao.novo@example.com']);
    }

    public function test_atualizar_perfil_com_email_existente_retorna_409(): void
    {
        User::factory()->create(['email' => 'ocupado@example.com']);
        [, $token] = $this->usuarioAutenticado();

        $this->withToken($token)->putJson('/login/me', [
            'nome' => 'João',
            'email' => 'ocupado@example.com',
        ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Email already exists');
    }

    public function test_troca_de_senha_com_senha_atual_errada_retorna_400(): void
    {
        [, $token] = $this->usuarioAutenticado();

        $this->withToken($token)->patchJson('/login/me/change-password', [
            'senhaAtual' => 'errada',
            'novaSenha' => 'NovaSenha@123',
        ])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Current password is incorrect');
    }

    public function test_troca_de_senha_com_sucesso(): void
    {
        [$user, $token] = $this->usuarioAutenticado();

        $this->withToken($token)->patchJson('/login/me/change-password', [
            'senhaAtual' => 'Senha@123',
            'novaSenha' => 'NovaSenha@123',
        ])->assertStatus(200);

        $this->assertTrue(Hash::check('NovaSenha@123', $user->fresh()->password));

        $this->postJson('/login', [
            'email' => 'joao@example.com',
            'senha' => 'NovaSenha@123',
        ])->assertStatus(200);
    }

    public function test_logout_revoga_o_token(): void
    {
        [, $token] = $this->usuarioAutenticado();

        $this->withToken($token)->postJson('/login/logout')->assertStatus(200);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // O guard mantém o usuário resolvido em memória; em produção cada
        // requisição é um processo novo. Limpamos para validar a revogação.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/login/me')->assertStatus(401);
    }
}
