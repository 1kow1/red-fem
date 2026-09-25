<?php

namespace App\Exceptions;

/**
 * Equivalente a NoAllowedOperationException.
 *
 * O GlobalUsuarioHandlerException responde HTTP 401 com corpo statusCode 400.
 * Esse comportamento inconsistente é replicado por fidelidade.
 */
class NoAllowedOperationException extends ApiException
{
    public function __construct(string $message = 'Operation no Allowed')
    {
        parent::__construct($message, 401, 400);
    }
}
