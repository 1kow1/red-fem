<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migra a coleção MongoDB "consulta".
 *
 * Referências convertidas em chaves estrangeiras:
 * - pacienteId (id bruto)   -> paciente_id
 * - usuario (DBRef)         -> medico_id
 * - execucaoFormulario (DBRef) -> execucao_formulario_id (FK adicionada em migration posterior,
 *   para resolver a referência circular entre consultas e execucoes_formulario)
 *
 * `pacienteNome` é um campo desnormalizado mantido para preservar o comportamento
 * de consultas/filtros e a saída da API.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('paciente_id')
                ->constrained('pacientes');

            $table->foreignId('medico_id')->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Sem constraint nesta migration: execucoes_formulario ainda não existe.
            $table->unsignedBigInteger('execucao_formulario_id')->nullable();

            $table->string('paciente_nome')->nullable();
            $table->dateTime('data_hora')->nullable();
            $table->string('tipo_consulta');
            $table->boolean('ativo')->default(true);
            $table->string('status')->default('PENDENTE')->index();

            $table->timestamps();

            $table->index('data_hora');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultas');
    }
};
