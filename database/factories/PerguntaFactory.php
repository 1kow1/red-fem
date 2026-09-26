<?php

namespace Database\Factories;

use App\Enums\TipoPergunta;
use App\Models\Pergunta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Pergunta>
 */
class PerguntaFactory extends Factory
{
    protected $model = Pergunta::class;

    public function definition(): array
    {
        return [
            'enunciado' => fake()->sentence(),
            'tipo' => TipoPergunta::TEXTUAL,
            'alternativas' => [],
        ];
    }
}
