<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migra a coleção MongoDB "paciente".
 *
 * O campo `consultas` (lista de DBRef, lazy) NÃO é armazenado como coluna:
 * o relacionamento é derivado de `consultas.paciente_id` (chave estrangeira).
 *
 * `dataDeNascimento` -> data_nascimento
 * `estadoCivil`      -> estado_civil
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pacientes', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('sexo');
            $table->string('cpf')->unique();
            $table->string('email')->nullable();
            $table->string('telefone')->nullable();
            $table->date('data_nascimento');
            $table->string('cidade');
            $table->string('uf', 2);
            $table->string('estado_civil');
            $table->string('profissao');
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pacientes');
    }
};
