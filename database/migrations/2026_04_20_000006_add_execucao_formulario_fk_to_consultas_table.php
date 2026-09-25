<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fecha a referência circular entre consultas e execucoes_formulario.
 *
 * No MongoDB original a consulta possui um DBRef direto (`execucaoFormulario`)
 * e a execução possui o id da consulta (`idConsulta`). Ambas as direções são
 * preservadas aqui: a FK de execucoes_formulario.consulta_id é criada na
 * migration da tabela e esta migration adiciona a FK no outro sentido.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            $table->foreign('execucao_formulario_id')
                ->references('id')
                ->on('execucoes_formulario')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('consultas', function (Blueprint $table) {
            $table->dropForeign(['execucao_formulario_id']);
        });
    }
};
