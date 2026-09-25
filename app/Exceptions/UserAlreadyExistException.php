<?php

namespace App\Exceptions;

/**
 * Equivalente a UserAlreadyExistException -> HTTP 409.
 */
class UserAlreadyExistException extends ApiException
{
    public function __construct(string $message = 'User already exists')
    {
        parent::__construct($message, 409, 409);
    }
}
