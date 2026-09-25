<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migra a coleção MongoDB "formulario".
 *
 * Estruturas embutidas preservadas como JSON:
 * - formularioPerguntas: lista de { perguntaId, posicao }
 *
 * Referências convertidas em chaves estrangeiras:
 * - idFormularioVersaoAntiga -> formulario_pai_id (auto-referência)
 * - medico (DBRef)           -> medico_id
 *
 * Observação: a entidade original NÃO possui o campo `hash`
 * (o hash era uma invenção da migração parcial anterior e foi removido).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formularios', function (Blueprint $table) {
            $table->id();

            $table->foreignId('formulario_pai_id')->nullable()
                ->constrained('formularios')
                ->nullOnDelete();

            $table->integer('versao')->default(1);
            $table->boolean('liberado_para_uso')->default(false);
            $table->boolean('ativo')->default(true);
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->string('especialidade')->index();

            $table->foreignId('medico_id')->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Lista embutida FormularioPergunta [{ perguntaId, posicao }]
            $table->json('formulario_perguntas')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formularios');
    }
};
