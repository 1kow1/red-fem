<?php

use App\Services\TarefaService;
use App\Services\TokenCleanupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Tarefas agendadas
|--------------------------------------------------------------------------
|
| Em hospedagem compartilhada, o agendador do Laravel é acionado por um cron
| chamando `php artisan schedule:run` a cada minuto (ou no menor intervalo
| permitido pelo plano).
|
*/

// Execuções completas e não liberadas: diariamente à meia-noite.
// (No Spring rodava a cada 60s; decisão de negócio alterada na migração.)
Schedule::call(fn () => app(TarefaService::class)->liberarExecucaoFormulario())
    ->dailyAt('00:00')
    ->timezone('America/Sao_Paulo')
    ->name('liberar-execucoes-formulario')
    ->withoutOverlapping();

// Tokens de reset de senha expirados: de hora em hora (como no Spring).
Schedule::call(fn () => app(TokenCleanupService::class)->cleanupExpiredTokens())
    ->hourly()
    ->name('limpar-tokens-reset')
    ->withoutOverlapping();
