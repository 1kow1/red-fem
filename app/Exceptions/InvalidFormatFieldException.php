<?php

namespace App\Exceptions;

/**
 * Equivalente a InvalidFormatFieldException -> HTTP 400.
 */
class InvalidFormatFieldException extends ApiException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 400, 400);
    }
}
