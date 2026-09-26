<?php

namespace App\Exceptions;

/**
 * Equivalente a ExecutionFormulatioIllegalOperationException -> HTTP 400.
 */
class ExecutionFormulatioIllegalOperationException extends ApiException
{
    public function __construct(string $message = 'Illegal Operation in execution form')
    {
        parent::__construct($message, 400, 400);
    }
}
