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
     * Reproduz o UsuarioSeeder do Spring Boot: cria o usuário administrador
     * inicial somente quando a tabela de usuários está vazia.
     *
     * Valores do original (hardcoded em org.redefem.anamnese.seeder.UsuarioSeeder):
     * nome Administrador1, email eleuteriokaina@gmail.com, senha AguasProfundas1,
     * cargo ADMINISTRADOR, telefone 11999999999.
     */
    public function run(): void
    {
        if (User::query()->exists()) {
            return;
        }

        User::create([
            'nome' => 'Administrador1',
            'email' => 'eleuteriokaina@gmail.com',
            'password' => Hash::make('AguasProfundas1'),
            'crm' => null,
            'telefone' => '11999999999',
            'cargo' => Cargo::ADMINISTRADOR,
            'especialidade' => Especialidade::NENHUMA,
            'ativo' => true,
            'temporary_password' => true,
        ]);
    }
}
