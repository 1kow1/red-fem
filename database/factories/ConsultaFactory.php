<?php

namespace Database\Factories;

use App\Enums\Status;
use App\Models\Consulta;
use App\Models\Paciente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Consulta>
 */
class ConsultaFactory extends Factory
{
    protected $model = Consulta::class;

    public function definition(): array
    {
        return [
            'paciente_id' => Paciente::factory(),
            'medico_id' => null,
            'paciente_nome' => fake()->name(),
            'data_hora' => now(),
            'tipo_consulta' => 'PRIMEIRA_CONSULTA',
            'ativo' => true,
            'status' => Status::PENDENTE,
        ];
    }
}
