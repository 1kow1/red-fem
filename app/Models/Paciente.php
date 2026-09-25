<?php

namespace App\Models;

use App\Enums\EstadoCivil;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Equivalente a org.redefem.anamnese.models.Paciente (coleção "paciente").
 *
 * A lista `consultas` do MongoDB é derivada do relacionamento consultas.paciente_id.
 */
class Paciente extends Model
{
    use HasFactory;

    protected $table = 'pacientes';

    protected $fillable = [
        'nome',
        'sexo',
        'cpf',
        'email',
        'telefone',
        'data_nascimento',
        'cidade',
        'uf',
        'estado_civil',
        'profissao',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date',
            'estado_civil' => EstadoCivil::class,
            'ativo' => 'boolean',
        ];
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class, 'paciente_id');
    }
}
