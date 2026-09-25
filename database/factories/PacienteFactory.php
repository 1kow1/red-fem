<?php

namespace Database\Factories;

use App\Enums\EstadoCivil;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Paciente>
 */
class PacienteFactory extends Factory
{
    protected $model = Paciente::class;

    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'sexo' => fake()->randomElement(['M', 'F']),
            'cpf' => fake()->unique()->numerify('###########'),
            'email' => fake()->unique()->safeEmail(),
            'telefone' => fake()->numerify('###########'),
            'data_nascimento' => fake()->date(),
            'cidade' => fake()->city(),
            'uf' => fake()->stateAbbr(),
            'estado_civil' => fake()->randomElement(EstadoCivil::cases()),
            'profissao' => fake()->jobTitle(),
            'ativo' => true,
        ];
    }
}
