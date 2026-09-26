<?php

namespace App\Exceptions;

/**
 * Equivalente a FormularioNotFoundException -> HTTP 404.
 */
class FormularioNotFoundException extends ApiException
{
    public function __construct(string $message = 'Formulario not found')
    {
        parent::__construct($message, 404, 404);
    }
}
