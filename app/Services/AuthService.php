<?php

namespace App\Services;

use App\Exceptions\BadRequestException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Equivalente a org.redefem.anamnese.services.AuthService.
 *
 * O Spring gera o JWT aqui; na migração o token é gerado pelo Laravel Sanctum
 * (Bearer), então este serviço apenas verifica/gera o hash da senha.
 */
class AuthService
{
    /**
     * Verifica a senha informada contra o hash BCrypt do usuário.
     * Em caso de divergência lança BadRequestException("Invalid password") (HTTP 400),
     * como no AuthService.login do Spring.
     */
    public function verificarSenha(string $senha, User $user): void
    {
        if (! Hash::check($senha, $user->password)) {
            throw new BadRequestException('Invalid password');
        }
    }

    public function encode(string $senha): string
    {
        return Hash::make($senha);
    }
}
