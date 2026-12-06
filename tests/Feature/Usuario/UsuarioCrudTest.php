<?php

namespace Tests\Feature\Usuario;

use App\Enums\Cargo;
use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class UsuarioCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): array
    {
        $admin = User::factory()->create([
            'nome' => 'Admin',
            'email' => 'admin@example.com',
            'cargo' => Cargo::ADMINISTRADOR,
        ]);

        return [$admin, $admin->createToken('test')->plainTextToken];
    }

    public function test_cria_usuario_e_retorna_url_de_configuracao(): void
    {
        Mail::fake();
        [, $token] = $this->admin();

        $response = $this->withToken($token)->postJson('/users', [
            'nome' => 'Nova Secretária',
            'email' => 'secretaria@example.com',
            'cargo' => 'RECEPCIONISTA',
            'telefone' => '11999998888',
        ]);

        $response->assertStatus(201)->assertJsonStructure(['url']);
        $this->assertStringContainsString('resetarSenha?token=', $response->json('url'));

        $this->assertDatabaseHas('users', [
            'email' => 'secretaria@example.com',
            'cargo' => 'RECEPCIONISTA',
            'temporary_password' => true,
            'ativo' => true,
        ]);

        $this->assertDatabaseCount('password_reset_tokens', 1);

        Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) {
            return $mail->hasTo('secretaria@example.com') && $mail->assunto === 'Configuração inicial de senha';
        });
    }

    public function test_falha_no_envio_do_email_nao_cria_usuario_nem_token(): void
    {
        [, $token] = $this->admin();

        Mail::shouldReceive('to->send')
            ->andThrow(new TransportException('Connection could not be established'));

        $this->withToken($token)->postJson('/users', [
            'nome' => 'Nova Secretária',
            'email' => 'secretaria@example.com',
            'cargo' => 'RECEPCIONISTA',
        ])->assertStatus(500);

        $this->assertDatabaseMissing('users', ['email' => 'secretaria@example.com']);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_nao_permite_email_duplicado(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'ocupado@example.com']);
        [, $token] = $this->admin();

        $this->withToken($token)->postJson('/users', [
            'nome' => 'Outra Pessoa',
            'email' => 'ocupado@example.com',
            'cargo' => 'ACADEMICO',
        ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Email already exists');
    }

    public function test_medico_sem_especialidade_retorna_400(): void
    {
        Mail::fake();
        [, $token] = $this->admin();

        $this->withToken($token)->postJson('/users', [
            'nome' => 'Dr. Sem Especialidade',
            'email' => 'doutor@example.com',
            'cargo' => 'MEDICO',
            'crm' => 'CRM-999',
        ])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Especialidade cannot be null')
            ->assertJsonPath('statusCode', 400);
    }

    public function test_busca_usuario_por_id(): void
    {
        [, $token] = $this->admin();
        $alvo = User::factory()->create(['email' => 'alvo@example.com']);

        $this->withToken($token)->getJson('/users/'.$alvo->id)
            ->assertStatus(200)
            ->assertJsonPath('email', 'alvo@example.com');
    }

    public function test_busca_usuario_inexistente_retorna_404(): void
    {
        [, $token] = $this->admin();

        $this->withToken($token)->getJson('/users/999999')
            ->assertStatus(404)
            ->assertJsonPath('message', 'User not found')
            ->assertJsonPath('statusCode', 404);
    }

    public function test_atualiza_usuario_preservando_ativo(): void
    {
        [, $token] = $this->admin();
        $alvo = User::factory()->create([
            'nome' => 'Nome Antigo',
            'email' => 'antigo@example.com',
            'cargo' => Cargo::ACADEMICO,
            'ativo' => false,
        ]);

        $this->withToken($token)->putJson('/users/'.$alvo->id, [
            'nome' => 'Nome Novo',
            'email' => 'novo@example.com',
            'cargo' => 'ACADEMICO',
        ])
            ->assertStatus(200)
            ->assertJsonPath('nome', 'Nome Novo')
            ->assertJsonPath('email', 'novo@example.com')
            ->assertJsonPath('ativo', false);
    }

    public function test_alterna_ativo(): void
    {
        [, $token] = $this->admin();
        $alvo = User::factory()->create(['ativo' => true]);

        $this->withToken($token)->patchJson('/users', ['id' => $alvo->id])
            ->assertStatus(200);

        $this->assertDatabaseHas('users', ['id' => $alvo->id, 'ativo' => false]);
    }

    public function test_buscar_retorna_pagina_no_formato_do_spring(): void
    {
        [, $token] = $this->admin();
        User::factory()->count(3)->create();

        $this->withToken($token)->getJson('/users/buscar?page=0&size=2')
            ->assertStatus(200)
            ->assertJsonStructure([
                'content',
                'pageable' => ['offset', 'pageNumber', 'pageSize', 'paged', 'unpaged'],
                'last',
                'totalPages',
                'totalElements',
                'size',
                'number',
                'sort',
                'first',
                'numberOfElements',
                'empty',
            ])
            ->assertJsonPath('number', 0)
            ->assertJsonPath('size', 2)
            ->assertJsonCount(2, 'content')
            ->assertJsonPath('totalElements', 4);
    }

    public function test_admin_altera_senha_do_usuario(): void
    {
        [, $token] = $this->admin();
        $alvo = User::factory()->create(['temporary_password' => true]);

        $this->withToken($token)->patchJson('/users/'.$alvo->id.'/change-password', [
            'senha' => 'NovaSenha1',
        ])->assertStatus(200)->assertJsonPath('message', 'Password changed successfully');

        $alvo->refresh();
        $this->assertTrue(Hash::check('NovaSenha1', $alvo->password));
        $this->assertFalse($alvo->temporary_password);
    }

    public function test_rotas_de_usuario_exigem_autenticacao(): void
    {
        $this->getJson('/users/buscar')->assertStatus(401);
        $this->postJson('/users', [])->assertStatus(401);
    }

    public function test_template_de_email_renderiza_nome_e_link(): void
    {
        $html = (new ResetPasswordMail('Maria', 'http://localhost:5173/resetarSenha?token=abc', 'Redefinição de senha'))
            ->render();

        $this->assertStringContainsString('Maria', $html);
        $this->assertStringContainsString('http://localhost:5173/resetarSenha?token=abc', $html);
    }
}
