<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Base das exceções que reproduzem o ErrorResponse do Spring Boot:
 *
 *   { "message": string, "statusCode": int }
 *
 * `httpStatus` é o status HTTP da resposta; `bodyStatusCode` é o valor do campo
 * `statusCode` no corpo. Eles normalmente coincidem, exceto em
 * NoAllowedOperationException (HTTP 401, corpo 400), replicando o comportamento
 * original do GlobalUsuarioHandlerException.
 */
abstract class ApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $httpStatus,
        public readonly int $bodyStatusCode,
    ) {
        parent::__construct($message);
    }
}
