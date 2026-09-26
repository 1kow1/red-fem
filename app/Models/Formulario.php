<?php

namespace App\Models;

use App\Enums\Especialidade;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Equivalente a org.redefem.anamnese.models.Formulario (coleção "formulario").
 *
 * A lista embutida `formularioPerguntas` ([{ perguntaId, posicao }]) é armazenada
 * como JSON na coluna `formulario_perguntas`, preservando a estrutura original.
 */
class Formulario extends Model
{
    use HasFactory;

    protected $table = 'formularios';

    protected $fillable = [
        'formulario_pai_id',
        'versao',
        'liberado_para_uso',
        'ativo',
        'titulo',
        'descricao',
        'especialidade',
        'medico_id',
        'formulario_perguntas',
    ];

    protected function casts(): array
    {
        return [
            'versao' => 'integer',
            'liberado_para_uso' => 'boolean',
            'ativo' => 'boolean',
            'especialidade' => Especialidade::class,
            'formulario_perguntas' => 'array',
        ];
    }

    public function medico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'medico_id');
    }

    /**
     * Versão anterior (idFormularioVersaoAntiga).
     */
    public function formularioPai(): BelongsTo
    {
        return $this->belongsTo(Formulario::class, 'formulario_pai_id');
    }

    public function versoesFilhas(): HasMany
    {
        return $this->hasMany(Formulario::class, 'formulario_pai_id');
    }
}
