<?php

namespace App\Services;

use App\Models\PasswordResetToken;

/**
 * Equivalente a org.redefem.anamnese.services.TokenCleanupService.
 * Remove os tokens de reset de senha expirados.
 */
class TokenCleanupService
{
    /**
     * @return int quantidade de tokens removidos
     */
    public function cleanupExpiredTokens(): int
    {
        return PasswordResetToken::query()
            ->where('expires_at', '<', now())
            ->delete();
    }
}
