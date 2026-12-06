<?php

namespace Database\Seeders;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Garante o usuário administrador inicial. Idempotente: se o e-mail já
     * existir, não cria outro (evita violar o índice único em `users.email`).
     *
     * Valores do original (hardcoded em org.redefem.anamnese.seeder.UsuarioSeeder):
     * nome Administrador1, email eleuteriokaina@gmail.com, senha AguasProfundas1,
     * cargo ADMINISTRADOR, telefone 11999999999.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'eleuteriokaina@gmail.com'],
            [
                'nome' => 'Administrador1',
                'password' => Hash::make('AguasProfundas1'),
                'crm' => null,
                'telefone' => '11999999999',
                'cargo' => Cargo::ADMINISTRADOR,
                'especialidade' => Especialidade::NENHUMA,
                'ativo' => true,
                'temporary_password' => true,
            ],
        );
    }
}
