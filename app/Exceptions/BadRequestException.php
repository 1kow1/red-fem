<?php

namespace App\Exceptions;

/**
 * Equivalente a BadRequestException -> HTTP 400.
 */
class BadRequestException extends ApiException
{
    public function __construct(string $message = 'Bad Request')
    {
        parent::__construct($message, 400, 400);
    }
}
