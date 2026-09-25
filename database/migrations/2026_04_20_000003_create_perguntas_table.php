<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migra a coleção MongoDB "pergunta".
 *
 * Estruturas embutidas preservadas como JSON:
 * - alternativas: lista de { texto, posicao }
 *
 * Observação: a entidade original NÃO possui o campo `ativo`
 * (inventado na migração parcial anterior e removido).
 *
 * tipo: MULTIPLA_ESCOLHA, TEXTUAL, DICOTOMICA, SELECAO_UNICA
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perguntas', function (Blueprint $table) {
            $table->id();
            $table->text('enunciado');
            $table->string('tipo');

            // Lista embutida Alternativa [{ texto, posicao }]
            $table->json('alternativas')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perguntas');
    }
};
