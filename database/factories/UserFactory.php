<?php

namespace Database\Factories;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'crm' => null,
            'telefone' => fake()->numerify('#########'),
            // MEDICO exige CRM/especialidade; o estado válido é criado por medico().
            'cargo' => fake()->randomElement([
                Cargo::ADMINISTRADOR,
                Cargo::RECEPCIONISTA,
                Cargo::ACADEMICO,
            ]),
            'especialidade' => fake()->randomElement(Especialidade::cases()),
            'ativo' => true,
            'temporary_password' => true,
        ];
    }

    /**
     * Usuário médico (exige CRM e especialidade, como no domínio original).
     */
    public function medico(): static
    {
        return $this->state(fn (array $attributes) => [
            'cargo' => Cargo::MEDICO,
            'crm' => fake()->unique()->numerify('CRM########'),
            'especialidade' => fake()->randomElement([
                Especialidade::GINECOLOGIA,
                Especialidade::ONCOLOGIA,
                Especialidade::ODONTOLOGIA,
            ]),
        ]);
    }
}
