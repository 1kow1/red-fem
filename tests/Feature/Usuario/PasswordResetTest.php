<?php

namespace Tests\Feature\Usuario;

use App\Mail\ResetPasswordMail;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_envia_email_e_cria_token(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'recupera@example.com']);

        $this->postJson('/users/forgot-password', ['email' => 'recupera@example.com'])
            ->assertStatus(200)
            ->assertJsonPath('message', 'Password reset email sent successfully');

        $this->assertDatabaseHas('password_reset_tokens', [
            'user_id' => $user->id,
            'used' => false,
        ]);

        Mail::assertSent(ResetPasswordMail::class, fn ($mail) => $mail->assunto === 'Redefinição de senha');
    }

    public function test_forgot_password_email_inexistente_retorna_404(): void
    {
        Mail::fake();

        $this->postJson('/users/forgot-password', ['email' => 'nao@example.com'])
            ->assertStatus(404)
            ->assertJsonPath('message', 'User not found with email: nao@example.com');
    }

    public function test_reset_password_com_token_valido(): void
    {
        $user = User::factory()->create(['temporary_password' => true]);
        $token = PasswordResetToken::create([
            'token' => 'token-valido',
            'user_id' => $user->id,
            'expires_at' => now()->addHour(),
            'used' => false,
        ]);

        $this->postJson('/users/reset-password', [
            'token' => 'token-valido',
            'senha' => 'NovaSenha@123',
        ])->assertStatus(200)->assertJsonPath('message', 'Password reset successfully');

        $user->refresh();
        $this->assertTrue(Hash::check('NovaSenha@123', $user->password));
        $this->assertFalse($user->temporary_password);
        $this->assertTrue($token->fresh()->used);
    }

    public function test_reset_password_com_token_invalido_retorna_401(): void
    {
        $this->postJson('/users/reset-password', [
            'token' => 'inexistente',
            'senha' => 'NovaSenha@123',
        ])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid credentials: Invalid or expired reset token')
            ->assertJsonPath('statusCode', 401);
    }

    public function test_reset_password_com_token_expirado_retorna_401(): void
    {
        $user = User::factory()->create();
        PasswordResetToken::create([
            'token' => 'expirado',
            'user_id' => $user->id,
            'expires_at' => now()->subMinute(),
            'used' => false,
        ]);

        $this->postJson('/users/reset-password', [
            'token' => 'expirado',
            'senha' => 'NovaSenha@123',
        ])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid credentials: Token has expired or already been used');
    }

    public function test_reset_password_com_senha_fraca_retorna_400(): void
    {
        $this->postJson('/users/reset-password', [
            'token' => 'qualquer',
            'senha' => '123',
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['senha']]);
    }

    public function test_validate_token(): void
    {
        $user = User::factory()->create();
        PasswordResetToken::create([
            'token' => 'ok',
            'user_id' => $user->id,
            'expires_at' => now()->addHour(),
            'used' => false,
        ]);

        $this->getJson('/users/validate-token?token=ok')
            ->assertStatus(200)
            ->assertJsonPath('message', 'Token is valid');

        $this->getJson('/users/validate-token?token=nao-existe')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid credentials: Invalid or expired reset token');
    }
}
