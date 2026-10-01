<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use PDOException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;
use Throwable;

class ErrorMaskingTest extends TestCase
{
    private function render(Throwable $e): Response
    {
        $request = Request::create('/login', 'POST');
        $request->headers->set('Accept', 'application/json');

        return app(ExceptionHandler::class)->render($request, $e);
    }

    public function test_query_exception_nao_vaza_driver_nem_sql(): void
    {
        $e = new QueryException(
            'mysql',
            'select * from `users` where `email` = ? limit 1',
            ['eleuteriokaina@gmail.com'],
            new PDOException('could not find driver'),
        );

        $response = $this->render($e);
        $body = (string) $response->getContent();
        $json = json_decode($body, true);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('An unexpected error occurred', $json['message'] ?? null);
        $this->assertSame(500, $json['statusCode'] ?? null);
        $this->assertStringNotContainsString('could not find driver', $body);
        $this->assertStringNotContainsString('select', strtolower($body));
        $this->assertStringNotContainsString('users', strtolower($body));
        $this->assertStringNotContainsString('eleuteriokaina', $body);
    }

    public function test_excecao_generica_e_mascarada(): void
    {
        $response = $this->render(new RuntimeException('segredo interno: select * from usuarios'));
        $body = (string) $response->getContent();
        $json = json_decode($body, true);

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('An unexpected error occurred', $json['message'] ?? null);
        $this->assertStringNotContainsString('segredo', $body);
        $this->assertStringNotContainsString('select', strtolower($body));
    }
}
