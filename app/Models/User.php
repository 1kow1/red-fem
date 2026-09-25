<?php

namespace App\Models;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Equivalente a org.redefem.anamnese.models.Usuario (coleção "usuario").
 *
 * A coluna `password` corresponde ao campo `senha` do Spring.
 * Campos de auditoria: created_at/updated_at (dataCriacao/dataAtualizacao).
 */
class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;

    protected $fillable = [
        'nome',
        'email',
        'password',
        'crm',
        'telefone',
        'cargo',
        'especialidade',
        'ativo',
        'temporary_password',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'cargo' => Cargo::class,
            'especialidade' => Especialidade::class,
            'ativo' => 'boolean',
            'temporary_password' => 'boolean',
        ];
    }

    public function consultas(): HasMany
    {
        return $this->hasMany(Consulta::class, 'medico_id');
    }

    public function formularios(): HasMany
    {
        return $this->hasMany(Formulario::class, 'medico_id');
    }

    public function execucoesFormulario(): HasMany
    {
        return $this->hasMany(ExecucaoFormulario::class, 'usuario_id');
    }
}
