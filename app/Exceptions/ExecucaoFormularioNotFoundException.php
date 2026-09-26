<?php

namespace App\Exceptions;

/**
 * Equivalente a ExecucaoFormularioNotFoundException -> HTTP 404.
 */
class ExecucaoFormularioNotFoundException extends ApiException
{
    public function __construct(string $message = 'ExecucaoFormulario not found')
    {
        parent::__construct($message, 404, 404);
    }
}
