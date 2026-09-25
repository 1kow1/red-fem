<?php

namespace App\Exceptions;

/**
 * Equivalente a ConsultaNotFoundException -> HTTP 404.
 */
class ConsultaNotFoundException extends ApiException
{
    public function __construct(string $message = 'Consulta not found')
    {
        parent::__construct($message, 404, 404);
    }
}
