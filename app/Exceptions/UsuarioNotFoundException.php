<?php

namespace App\Exceptions;

/**
 * Equivalente a UsuarioNotFoundException -> HTTP 404.
 */
class UsuarioNotFoundException extends ApiException
{
    public function __construct(string $message = 'User not found')
    {
        parent::__construct($message, 404, 404);
    }
}
