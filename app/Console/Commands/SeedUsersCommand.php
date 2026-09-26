<?php

namespace App\Console\Commands;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Equivalente ao UsuarioSeederService do Spring (acionado por `--seed-user <n>`).
 * Cria usuários fake com senha padrão "123456".
 */
class SeedUsersCommand extends Command
{
    protected $signature = 'app:seed-users {quantidade : Quantidade de usuários a criar}';

    protected $description = 'Cria usuários fake com senha padrão 123456';

    public function handle(): int
    {
        $quantidade = (int) $this->argument('quantidade');

        for ($i = 0; $i < $quantidade; $i++) {
            User::create([
                'nome' => fake()->name(),
                'email' => fake()->unique()->safeEmail(),
                'password' => Hash::make('123456'),
                'crm' => fake()->unique()->numerify('##############'),
                'telefone' => fake()->numerify('###########'),
                'cargo' => fake()->randomElement(Cargo::cases()),
                'especialidade' => fake()->randomElement(Especialidade::cases()),
                'ativo' => true,
                'temporary_password' => true,
            ]);
        }

        $this->info("✅ {$quantidade} usuários fake criados com senha padrão: 123456");

        return self::SUCCESS;
    }
}
