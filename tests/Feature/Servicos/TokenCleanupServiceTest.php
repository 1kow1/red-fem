<?php

namespace Tests\Feature\Servicos;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Services\TokenCleanupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TokenCleanupServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_remove_apenas_tokens_expirados(): void
    {
        $user = User::factory()->create();

        $expirado = PasswordResetToken::create([
            'token' => 'expirado',
            'user_id' => $user->id,
            'expires_at' => now()->subHour(),
            'used' => false,
        ]);

        $valido = PasswordResetToken::create([
            'token' => 'valido',
            'user_id' => $user->id,
            'expires_at' => now()->addHour(),
            'used' => false,
        ]);

        $removidos = app(TokenCleanupService::class)->cleanupExpiredTokens();

        $this->assertSame(1, $removidos);
        $this->assertDatabaseMissing('password_reset_tokens', ['id' => $expirado->id]);
        $this->assertDatabaseHas('password_reset_tokens', ['id' => $valido->id]);
    }
}
