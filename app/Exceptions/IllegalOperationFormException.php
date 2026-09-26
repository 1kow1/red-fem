<?php

namespace App\Exceptions;

/**
 * Equivalente a IllegalOperationForm.
 *
 * O status HTTP é dinâmico (padrão 403) e o corpo repete o mesmo valor em
 * `statusCode`, como no FormularioHandlerException.
 */
class IllegalOperationFormException extends ApiException
{
    public function __construct(string $message = 'Operation no  allowed', int $statusCode = 403)
    {
        parent::__construct($message, $statusCode, $statusCode);
    }
}
