<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migra a coleção MongoDB "execucaoFormulario".
 *
 * Referências convertidas em chaves estrangeiras:
 * - idConsulta (id bruto)  -> consulta_id
 * - formularioId (id bruto) -> formulario_id
 * - usuario (DBRef)         -> usuario_id
 * - formulario (DBRef)      -> formulario_id (mesma referência de formularioId)
 *
 * Estruturas embutidas preservadas como JSON:
 * - respostas: lista de { enunciado, texto, perguntaId }
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('execucoes_formulario', function (Blueprint $table) {
            $table->id();

            $table->boolean('is_liberado')->default(false);
            $table->boolean('liberado_pelo_sistema')->default(false);
            $table->boolean('preenchimento_completo')->default(false);

            $table->foreignId('consulta_id')->nullable()
                ->constrained('consultas')
                ->nullOnDelete();

            $table->foreignId('formulario_id')->nullable()
                ->constrained('formularios')
                ->nullOnDelete();

            $table->foreignId('usuario_id')->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->dateTime('data_hora')->nullable();

            // Lista embutida Resposta [{ enunciado, texto, perguntaId }]
            $table->json('respostas')->nullable();

            $table->timestamps();

            // Índice para a tarefa agendada que busca execuções completas e não liberadas.
            $table->index(['is_liberado', 'preenchimento_completo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('execucoes_formulario');
    }
};
