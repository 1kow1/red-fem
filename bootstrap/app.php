<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\AssignRequestId;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Resposta de erro no formato do Spring, com o `X-Request-Id` anexado quando
 * disponível (facilita localizar o erro real no log).
 */
$json = function (Request $request, array $payload, int $status) {
    $response = response()->json($payload, $status);

    if ($requestId = $request->attributes->get('request_id')) {
        $response->headers->set('X-Request-Id', $requestId);
    }

    return $response;
};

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
            \App\Http\Middleware\TokenFromCookie::class,
        ]);

        // O cookie carrega o token puro do Sanctum (lido pelo TokenFromCookie).
        $middleware->encryptCookies(except: [\App\Http\Middleware\TokenFromCookie::COOKIE]);

        $middleware->append(AssignRequestId::class);
    })
    ->withExceptions(function (Exceptions $exceptions) use ($json) {
        /**
         * Exceções de domínio: reproduzem o ErrorResponse do Spring
         * ({ "message": string, "statusCode": int }).
         */
        $exceptions->render(fn (ApiException $e, Request $request) => $json(
            $request,
            ['message' => $e->getMessage(), 'statusCode' => $e->bodyStatusCode],
            $e->httpStatus,
        ));

        /**
         * Erros de validação: reproduzem o ValidationErrorResponse do Spring
         * ({ "errors": { campo: mensagem } }) com HTTP 400.
         */
        $exceptions->render(fn (ValidationException $e, Request $request) => $json(
            $request,
            ['errors' => collect($e->errors())->map(fn ($messages) => $messages[0])->all()],
            400,
        ));

        /**
         * Violação de índice único no MySQL: o Spring tratava DuplicateKeyException
         * respondendo 400 com "CRM already exist." ou "E-mail already exist.".
         *
         * Qualquer outro erro de banco é mascarado: nunca expor SQL, driver,
         * host ou credenciais na resposta.
         */
        $exceptions->render(function (QueryException $e, Request $request) use ($json) {
            if (($e->errorInfo[1] ?? null) === 1062 || str_contains($e->getMessage(), 'UNIQUE constraint failed')) {
                $message = str_contains($e->getMessage(), 'crm')
                    ? 'CRM already exist.'
                    : 'E-mail already exist.';

                return $json($request, ['message' => $message, 'statusCode' => 400], 400);
            }

            return $json($request, ['message' => 'An unexpected error occurred', 'statusCode' => 500], 500);
        });

        $exceptions->render(fn (AuthenticationException $e, Request $request) => $json(
            $request,
            ['message' => 'User not authenticated', 'statusCode' => 401],
            401,
        ));

        $exceptions->render(fn (AccessDeniedHttpException $e, Request $request) => $json(
            $request,
            ['message' => 'Access forbidden: '.$e->getMessage(), 'statusCode' => 403],
            403,
        ));

        $exceptions->render(fn (ModelNotFoundException $e, Request $request) => $json(
            $request,
            ['message' => 'Resource not found', 'statusCode' => 404],
            404,
        ));

        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $json(
            $request,
            ['message' => 'Resource not found', 'statusCode' => 404],
            404,
        ));

        /**
         * Mascaramento de erros internos.
         *
         * Executa sobre a resposta final: apenas respostas **5xx** são
         * substituídas pela mensagem genérica (sem SQL, driver, caminho ou
         * trace). Respostas 4xx (401, 403, 404, 419, 429, ...) são preservadas
         * com o status e o corpo originais — antes, um catch-all de Throwable
         * transformava indevidamente alguns 4xx em 500.
         */
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) use ($json) {
            if ($response->getStatusCode() >= 500) {
                return $json($request, ['message' => 'An unexpected error occurred', 'statusCode' => 500], 500);
            }

            return $response;
        });

        /**
         * Registro do erro real.
         *
         * - Erros esperados (validação, autenticação/autorização, 404 de
         *   domínio, HTTP < 500, respostas HTTP < 500) não são registrados,
         *   para não poluir o log.
         * - Erros internos são registrados com a exceção completa (mensagem e
         *   trace), método, rota e o `request_id` que aparece no cabeçalho
         *   `X-Request-Id` da resposta.
         *
         * Retornar `false` assume o controle do log e evita duplicidade.
         */
        $exceptions->report(function (Throwable $e) {
            $statusEsperado = match (true) {
                $e instanceof HttpExceptionInterface => $e->getStatusCode(),
                $e instanceof HttpResponseException => $e->getResponse()->getStatusCode(),
                default => null,
            };

            if ($e instanceof ValidationException
                || $e instanceof AuthenticationException
                || $e instanceof AuthorizationException
                || $e instanceof ModelNotFoundException
                || $e instanceof ApiException
                || ($statusEsperado !== null && $statusEsperado < 500)) {
                return false;
            }

            try {
                Log::error('Erro interno nao tratado', [
                    'exception' => $e,
                    'method' => request()?->method(),
                    'path' => request()?->path(),
                    'request_id' => request()?->attributes->get('request_id'),
                ]);
            } catch (Throwable) {
                // Uma falha ao registrar o log não pode derrubar a resposta.
            }

            return false;
        });
    })->create();
