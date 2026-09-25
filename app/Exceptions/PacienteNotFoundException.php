<?php

namespace App\Exceptions;

/**
 * Equivalente a PacienteNotFoundException -> HTTP 404.
 */
class PacienteNotFoundException extends ApiException
{
    public function __construct(string $message = 'Patient not found')
    {
        parent::__construct($message, 404, 404);
    }
}
