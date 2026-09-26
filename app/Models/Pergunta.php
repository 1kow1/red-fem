<?php

namespace App\Models;

use App\Enums\TipoPergunta;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Equivalente a org.redefem.anamnese.models.Pergunta (coleção "pergunta").
 *
 * A lista embutida `alternativas` ([{ texto, posicao }]) é armazenada como JSON.
 * Observação: a entidade original não possui campo `ativo`.
 */
class Pergunta extends Model
{
    use HasFactory;

    protected $table = 'perguntas';

    protected $fillable = [
        'enunciado',
        'tipo',
        'alternativas',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoPergunta::class,
            'alternativas' => 'array',
        ];
    }
}
