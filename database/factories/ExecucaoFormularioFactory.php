<?php

namespace Database\Factories;

use App\Models\Consulta;
use App\Models\ExecucaoFormulario;
use App\Models\Formulario;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ExecucaoFormulario>
 */
class ExecucaoFormularioFactory extends Factory
{
    protected $model = ExecucaoFormulario::class;

    public function definition(): array
    {
        return [
            'is_liberado' => false,
            'liberado_pelo_sistema' => false,
            'preenchimento_completo' => false,
            'consulta_id' => Consulta::factory(),
            'formulario_id' => Formulario::factory(),
            'usuario_id' => User::factory(),
            'data_hora' => now(),
            'respostas' => [],
        ];
    }
}
