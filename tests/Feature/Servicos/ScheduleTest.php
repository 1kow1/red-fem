<?php

namespace Tests\Feature\Servicos;

use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class ScheduleTest extends TestCase
{
    public function test_tarefa_diaria_de_liberacao_e_limpeza_de_tokens(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();

        $eventos = collect(app(Schedule::class)->events());

        $liberar = $eventos->firstWhere('description', 'liberar-execucoes-formulario');
        $this->assertNotNull($liberar);
        // Diariamente à meia-noite, no fuso America/Sao_Paulo.
        $this->assertSame('0 0 * * *', $liberar->expression);
        $this->assertSame('America/Sao_Paulo', $liberar->timezone);

        $limpeza = $eventos->firstWhere('description', 'limpar-tokens-reset');
        $this->assertNotNull($limpeza);
        $this->assertSame('0 * * * *', $limpeza->expression);
    }
}
