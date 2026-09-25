<?php

namespace Tests\Unit;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use App\Enums\EstadoCivil;
use App\Enums\Status;
use App\Enums\TipoPergunta;
use App\Support\SpringPage;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\TestCase;

class SpringPageTest extends TestCase
{
    public function test_formata_paginador_no_formato_do_spring(): void
    {
        $paginator = new LengthAwarePaginator(
            items: [['id' => 1], ['id' => 2]],
            total: 12,
            perPage: 5,
            currentPage: 2,
        );

        $page = SpringPage::fromPaginator($paginator, [['id' => 1], ['id' => 2]]);

        $this->assertSame(12, $page['totalElements']);
        $this->assertSame(3, $page['totalPages']);
        $this->assertSame(1, $page['number']);          // base 0
        $this->assertSame(5, $page['size']);
        $this->assertSame(2, $page['numberOfElements']);
        $this->assertFalse($page['first']);
        $this->assertFalse($page['last']);
        $this->assertFalse($page['empty']);
        $this->assertFalse($page['pageable']['unpaged']);
        $this->assertSame(5, $page['pageable']['offset']);
        $this->assertSame(1, $page['pageable']['pageNumber']);
        $this->assertTrue($page['sort']['sorted']);
    }

    public function test_pagina_unica_e_primeira_e_ultima(): void
    {
        $paginator = new LengthAwarePaginator([['id' => 1]], 1, 10, 1);

        $page = SpringPage::fromPaginator($paginator, [['id' => 1]]);

        $this->assertTrue($page['first']);
        $this->assertTrue($page['last']);
        $this->assertSame(0, $page['number']);
        $this->assertSame(0, $page['pageable']['offset']);
    }

    public function test_valores_dos_enums_correspondem_ao_spring(): void
    {
        $this->assertSame(
            ['ADMINISTRADOR', 'RECEPCIONISTA', 'MEDICO', 'RESIDENTE', 'ACADEMICO'],
            array_column(Cargo::cases(), 'value')
        );

        $this->assertSame(
            ['GINECOLOGIA', 'ONCOLOGIA', 'ODONTOLOGIA', 'NENHUMA'],
            array_column(Especialidade::cases(), 'value')
        );

        $this->assertSame(
            ['PENDENTE', 'CANCELADA', 'CONCLUIDA'],
            array_column(Status::cases(), 'value')
        );

        $this->assertSame(
            ['MULTIPLA_ESCOLHA', 'TEXTUAL', 'DICOTOMICA', 'SELECAO_UNICA'],
            array_column(TipoPergunta::cases(), 'value')
        );

        $this->assertSame(
            ['CASADA', 'SOLTEIRA', 'VIUVA', 'CASADO', 'SOLTEIRO', 'VIUVO', 'DIVORCIADA', 'DIVORCIADO'],
            array_column(EstadoCivil::cases(), 'value')
        );
    }
}
