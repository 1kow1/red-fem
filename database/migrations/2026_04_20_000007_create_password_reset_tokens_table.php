<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migra a coleção MongoDB "PasswordResetToken".
 *
 * - userId (id bruto) -> user_id (chave estrangeira)
 * - token             -> token (único)
 * - expiresAt         -> expires_at (validade de 1 hora definida no domínio)
 * - used              -> used
 * - createdAt         -> created_at (a entidade original não possui updatedAt)
 *
 * Esta tabela NÃO usa o broker de reset de senha padrão do Laravel
 * (o fluxo é próprio e replica o comportamento do Spring).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('token')->unique();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->dateTime('expires_at');
            $table->boolean('used')->default(false);
            $table->timestamp('created_at')->nullable();

            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
    }
};
