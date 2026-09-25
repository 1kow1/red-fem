<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Equivalente a org.redefem.anamnese.models.PasswordResetToken
 * (coleção "PasswordResetToken").
 *
 * O token expira em 1 hora (definido no domínio, como no Spring).
 * A entidade original não possui updated_at.
 */
class PasswordResetToken extends Model
{
    protected $table = 'password_reset_tokens';

    public const UPDATED_AT = null;

    protected $fillable = [
        'token',
        'user_id',
        'expires_at',
        'used',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isExpired(): bool
    {
        return now()->isAfter($this->expires_at);
    }

    public function isValid(): bool
    {
        return ! $this->used && ! $this->isExpired();
    }
}
