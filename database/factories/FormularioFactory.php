<?php

namespace Database\Factories;

use App\Enums\Especialidade;
use App\Models\Formulario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Formulario>
 */
class FormularioFactory extends Factory
{
    protected $model = Formulario::class;

    public function definition(): array
    {
        return [
            'formulario_pai_id' => null,
            'versao' => 1,
            'liberado_para_uso' => false,
            'ativo' => true,
            'titulo' => fake()->sentence(3),
            'descricao' => fake()->sentence(),
            'especialidade' => Especialidade::GINECOLOGIA,
            'medico_id' => User::factory(),
            'formulario_perguntas' => [],
        ];
    }
}
