<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Equivalente a org.redefem.anamnese.models.ExecucaoFormulario
 * (coleção "execucaoFormulario").
 *
 * A lista embutida `respostas` ([{ enunciado, texto, perguntaId }]) é armazenada
 * como JSON na coluna `respostas`.
 */
class ExecucaoFormulario extends Model
{
    use HasFactory;

    protected $table = 'execucoes_formulario';

    protected $fillable = [
        'is_liberado',
        'liberado_pelo_sistema',
        'preenchimento_completo',
        'consulta_id',
        'formulario_id',
        'usuario_id',
        'data_hora',
        'respostas',
    ];

    protected function casts(): array
    {
        return [
            'is_liberado' => 'boolean',
            'liberado_pelo_sistema' => 'boolean',
            'preenchimento_completo' => 'boolean',
            'data_hora' => 'datetime',
            'respostas' => 'array',
        ];
    }

    public function consulta(): BelongsTo
    {
        return $this->belongsTo(Consulta::class, 'consulta_id');
    }

    public function formulario(): BelongsTo
    {
        return $this->belongsTo(Formulario::class, 'formulario_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
