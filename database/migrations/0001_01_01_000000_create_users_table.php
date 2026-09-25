<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migra a coleção MongoDB "usuario".
 *
 * Equivalências:
 * - senha               -> password (hash BCrypt)
 * - temporaryPassword   -> temporary_password
 * - dataCriacao         -> created_at
 * - dataAtualizacao     -> updated_at
 *
 * Colunas de enum armazenadas como string (valores validados no domínio PHP):
 * cargo: ADMINISTRADOR, RECEPCIONISTA, MEDICO, RESIDENTE, ACADEMICO
 * especialidade: GINECOLOGIA, ONCOLOGIA, ODONTOLOGIA, NENHUMA
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome');
            $table->string('email')->unique();
            $table->string('password');
            // CRM era único no MongoDB (índice crm_1). Em MySQL, NULLs múltiplos são permitidos.
            $table->string('crm')->nullable()->unique();
            $table->string('telefone')->nullable();
            $table->string('cargo')->index();
            $table->string('especialidade')->nullable()->index();
            $table->boolean('ativo')->default(true);
            $table->boolean('temporary_password')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
