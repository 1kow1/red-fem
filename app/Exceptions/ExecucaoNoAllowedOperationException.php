<?php

namespace App\Exceptions;

/**
 * Equivalente a ExecucaoNoAllowedOperation -> HTTP 403.
 */
class ExecucaoNoAllowedOperationException extends ApiException
{
    public function __construct(string $message = 'Operation no allowed')
    {
        parent::__construct($message, 403, 403);
    }
}
