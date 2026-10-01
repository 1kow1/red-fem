<?php

namespace Tests\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use PDOException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;
use Throwable;

class ErrorMaskingTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_erro_interno_e_mascarado_mas_registrado_no_log(): void
    {
        Log::spy();

        Route::get('/__boom', function () {
            throw new QueryException(
                'mysql',
                'select * from `users` where `email` = ? limit 1',
                ['eleuteriokaina@gmail.com'],
                new PDOException('could not find driver'),
            );
        });

        $response = $this->getJson('/__boom');

        $response->assertStatus(500)
            ->assertJsonPath('message', 'An unexpected error occurred')
            ->assertJsonPath('statusCode', 500)
            ->assertHeader('X-Request-Id');

        $response->assertDontSee('could not find driver', false);
        $response->assertDontSee('select', false);

        Log::shouldHaveReceived('error')
            ->once()
            ->withArgs(function ($message, $context = []) {
                return $message === 'Erro interno nao tratado'
                    && isset($context['exception'])
                    && str_contains($context['exception']->getMessage(), 'could not find driver')
                    && ($context['path'] ?? null) === '__boom'
                    && ! empty($context['request_id']);
            });
    }

    public function test_erro_esperado_de_dominio_nao_polui_o_log(): void
    {
        Log::spy();

        // Paciente inexistente -> ApiException (404), resposta esperada.
        $this->getJson('/pacientes/999999')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Patient not found');

        Log::shouldNotHaveReceived('error');
    }

    public function test_erros_4xx_nao_sao_transformados_em_500(): void
    {
        Log::spy();

        Route::get('/__forbidden', function () {
            throw new \Illuminate\Auth\Access\AuthorizationException('sem permissao');
        });

        Route::get('/__throttled', function () {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json(['message' => 'Too Many Attempts.'], 429),
            );
        });

        $this->getJson('/__forbidden')->assertStatus(403);
        $this->getJson('/__throttled')
            ->assertStatus(429)
            ->assertJsonPath('message', 'Too Many Attempts.');

        Log::shouldNotHaveReceived('error');
    }
}
