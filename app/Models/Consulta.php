<?php

namespace App\Models;

use App\Enums\Status;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Equivalente a org.redefem.anamnese.models.Consulta (coleção "consulta").
 *
 * O campo desnormalizado `paciente_nome` é mantido por fidelidade ao original.
 */
class Consulta extends Model
{
    use HasFactory;

    protected $table = 'consultas';

    protected $fillable = [
        'paciente_id',
        'medico_id',
        'execucao_formulario_id',
        'paciente_nome',
        'data_hora',
        'tipo_consulta',
        'ativo',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'data_hora' => 'datetime',
            'status' => Status::class,
            'ativo' => 'boolean',
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'paciente_id');
    }

    public function medico(): BelongsTo
    {
        return $this->belongsTo(User::class, 'medico_id');
    }

    public function execucaoFormulario(): BelongsTo
    {
        return $this->belongsTo(ExecucaoFormulario::class, 'execucao_formulario_id');
    }
}
