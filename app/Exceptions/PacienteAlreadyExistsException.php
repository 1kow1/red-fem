<?php

namespace App\Exceptions;

/**
 * Equivalente a PacienteAlreadyExistsException -> HTTP 400 (não 409).
 */
class PacienteAlreadyExistsException extends ApiException
{
    public function __construct(string $message = 'Patient already exists')
    {
        parent::__construct($message, 400, 400);
    }
}
