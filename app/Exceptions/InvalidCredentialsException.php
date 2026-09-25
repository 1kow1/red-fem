<?php

namespace App\Exceptions;

/**
 * Equivalente a InvalidCredentialsException.
 *
 * O handler do Spring prefixa a mensagem com "Invalid credentials: " e responde
 * HTTP 401. O prefixo é aplicado aqui para que a mensagem final seja idêntica.
 */
class InvalidCredentialsException extends ApiException
{
    public function __construct(string $message = 'Unauthorized operation')
    {
        parent::__construct('Invalid credentials: '.$message, 401, 401);
    }
}
