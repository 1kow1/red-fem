<?php

namespace App\Console\Commands;

use App\Enums\EstadoCivil;
use App\Models\Paciente;
use Illuminate\Console\Command;

/**
 * Equivalente ao PacienteSeederService do Spring (acionado por `--seed-patient <n>`).
 *
 * Observação: o original usava CPF fixo ("12345678901234") para todos os
 * pacientes. Como no MySQL `pacientes.cpf` é único, geramos CPFs distintos.
 */
class SeedPatientsCommand extends Command
{
    protected $signature = 'app:seed-patients {quantidade : Quantidade de pacientes a criar}';

    protected $description = 'Cria pacientes fake';

    public function handle(): int
    {
        $quantidade = (int) $this->argument('quantidade');

        for ($i = 0; $i < $quantidade; $i++) {
            Paciente::create([
                'nome' => fake()->name(),
                'email' => fake()->safeEmail(),
                'telefone' => fake()->numerify('###########'),
                'data_nascimento' => fake()->date(),
                'estado_civil' => fake()->randomElement(EstadoCivil::cases()),
                'profissao' => fake()->jobTitle(),
                'cidade' => fake()->city(),
                'uf' => fake()->stateAbbr(),
                'ativo' => fake()->boolean(),
                'sexo' => fake()->randomElement(['M', 'F']),
                'cpf' => fake()->unique()->numerify('###########'),
            ]);
        }

        $this->info("✅ {$quantidade} pacientes gerados.");

        return self::SUCCESS;
    }
}
