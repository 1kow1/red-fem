<?php

use App\Exceptions\ApiException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        // O Spring Boot não usa prefixo /api nos endpoints; mantemos os mesmos caminhos.
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )->withMiddleware(function (Middleware $middleware) {
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        /**
         * Exceções de domínio: reproduzem o ErrorResponse do Spring
         * ({ "message": string, "statusCode": int }).
         */
        $exceptions->render(function (ApiException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'statusCode' => $e->bodyStatusCode,
            ], $e->httpStatus);
        });

        /**
         * Erros de validação: reproduzem o ValidationErrorResponse do Spring
         * ({ "errors": { campo: mensagem } }) com HTTP 400.
         */
        $exceptions->render(function (ValidationException $e) {
            $errors = [];
            foreach ($e->errors() as $field => $messages) {
                $errors[$field] = $messages[0];
            }

            return response()->json(['errors' => $errors], 400);
        });

        /**
         * Violação de índice único no MySQL: o Spring tratava DuplicateKeyException
         * respondendo 400 com "CRM already exist." ou "E-mail already exist.".
         *
         * Qualquer outro erro de banco é mascarado: nunca expor SQL, driver,
         * host ou credenciais na resposta.
         */
        $exceptions->render(function (QueryException $e) {
            if (($e->errorInfo[1] ?? null) === 1062 || str_contains($e->getMessage(), 'UNIQUE constraint failed')) {
                $message = str_contains($e->getMessage(), 'crm')
                    ? 'CRM already exist.'
                    : 'E-mail already exist.';

                return response()->json(['message' => $message, 'statusCode' => 400], 400);
            }

            return response()->json([
                'message' => 'An unexpected error occurred',
                'statusCode' => 500,
            ], 500);
        });

        $exceptions->render(function (AuthenticationException $e) {
            return response()->json([
                'message' => 'User not authenticated',
                'statusCode' => 401,
            ], 401);
        });

        $exceptions->render(function (AccessDeniedHttpException $e) {
            return response()->json([
                'message' => 'Access forbidden: '.$e->getMessage(),
                'statusCode' => 403,
            ], 403);
        });

        $exceptions->render(function (ModelNotFoundException $e) {
            return response()->json(['message' => 'Resource not found', 'statusCode' => 404], 404);
        });

        $exceptions->render(function (NotFoundHttpException $e) {
            return response()->json(['message' => 'Resource not found', 'statusCode' => 404], 404);
        });

        /**
         * Rede de segurança: qualquer exceção não tratada responde 500 com uma
         * mensagem genérica, sem vazar mensagem interna, SQL, caminho ou trace.
         * Exceções HTTP conhecidas (404/403/405...) seguem o tratamento padrão.
         */
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($e instanceof HttpExceptionInterface) {
                return null;
            }

            return response()->json([
                'message' => 'An unexpected error occurred',
                'statusCode' => 500,
            ], 500);
        });
    })->create();
