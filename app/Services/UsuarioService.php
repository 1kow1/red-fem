<?php

namespace App\Services;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use App\Exceptions\InvalidCredentialsException;
use App\Exceptions\InvalidFormatFieldException;
use App\Exceptions\UserAlreadyExistException;
use App\Exceptions\UsuarioNotFoundException;
use App\Mail\ResetPasswordMail;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Equivalente a org.redefem.anamnese.services.UsuarioService.
 *
 * Regras de negócio preservadas:
 * - criação gera senha aleatória (UUID) e token de reset de 1 hora, enviando
 *   e-mail com o link de configuração inicial;
 * - MEDICO exige CRM e especialidade;
 * - unicidade de e-mail e de CRM para médicos;
 * - ativação/inativação apenas alterna `ativo`;
 * - reset de senha marca temporary_password = false e consome o token.
 */
class UsuarioService
{
    /**
     * @return string URL de configuração inicial de senha (contrato do Spring).
     */
    public function criar(array $data): string
    {
        $cargo = Cargo::from($data['cargo']);
        $email = $data['email'];
        $crm = $data['crm'] ?? null;
        $especialidade = $data['especialidade'] ?? null;

        $existente = $cargo === Cargo::MEDICO
            ? User::query()->where('email', $email)->orWhere('crm', $crm)->first()
            : User::query()->where('email', $email)->first();

        if ($cargo === Cargo::MEDICO && empty($especialidade)) {
            throw new InvalidFormatFieldException('Especialidade cannot be null');
        }

        if ($cargo === Cargo::MEDICO && empty($crm)) {
            throw new InvalidFormatFieldException('Crm cannot be null');
        }

        if ($existente !== null && $existente->cargo === Cargo::MEDICO && $existente->crm !== null && $existente->crm === $crm) {
            throw new UserAlreadyExistException('Crm already exists');
        }

        if ($existente !== null) {
            throw new UserAlreadyExistException('Email already exists');
        }

        return DB::transaction(function () use ($data, $email, $crm, $cargo, $especialidade): string {
            $user = User::create([
                'nome' => $data['nome'],
                'email' => $email,
                'password' => Hash::make((string) Str::uuid()),
                'crm' => $crm,
                'telefone' => $data['telefone'] ?? null,
                'cargo' => $cargo,
                'especialidade' => $especialidade !== null ? Especialidade::from($especialidade) : null,
                'ativo' => $data['ativo'] ?? true,
                'temporary_password' => true,
            ]);

            $token = $this->criarTokenReset((int) $user->id);
            $url = $this->urlReset($token);

            Mail::to($email)->send(
                new ResetPasswordMail($data['nome'], $url, 'Configuração inicial de senha')
            );

            return $url;
        });
    }

    /**
     * Atualiza os dados do usuário.
     *
     * Decisão de migração documentada: o UsuarioDTO não possui senha e o
     * `save` do MongoDB sobrescrevia o documento inteiro (apagando a senha).
     * Aqui apenas as colunas representadas pelo DTO são atualizadas, preservando
     * a senha — o que preserva a intenção funcional do endpoint.
     */
    public function atualizar(array $data, int|string $id): User
    {
        $user = User::find($id);

        if ($user === null) {
            throw new UsuarioNotFoundException('User not found');
        }

        $user->nome = $data['nome'];
        $user->email = $data['email'];
        $user->cargo = Cargo::from($data['cargo']);
        $user->especialidade = ! empty($data['especialidade'])
            ? Especialidade::from($data['especialidade'])
            : null;
        $user->telefone = $data['telefone'] ?? null;
        $user->crm = $data['crm'] ?? null;
        // `ativo` é preservado, como no serviço original.
        $user->save();

        return $user;
    }

    public function buscar(int|string $id): User
    {
        $user = User::find($id);

        if ($user === null) {
            throw new UsuarioNotFoundException('User not found');
        }

        return $user;
    }

    public function inativarOuAtivar(int|string $id): User
    {
        $user = User::find($id);

        if ($user === null) {
            throw new UsuarioNotFoundException('User not found');
        }

        $user->ativo = ! $user->ativo;
        $user->save();

        return $user;
    }

    public function solicitarResetSenha(string $email): string
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            throw new UsuarioNotFoundException('User not found with email: '.$email);
        }

        PasswordResetToken::query()
            ->where('user_id', $user->id)
            ->where('used', false)
            ->delete();

        $token = $this->criarTokenReset((int) $user->id);
        $url = $this->urlReset($token);

        Mail::to($email)->send(
            new ResetPasswordMail($user->nome, $url, 'Redefinição de senha')
        );

        return $token;
    }

    public function resetarSenhaComToken(string $token, string $novaSenha): void
    {
        $reset = PasswordResetToken::query()
            ->where('token', $token)
            ->where('used', false)
            ->first();

        if ($reset === null) {
            throw new InvalidCredentialsException('Invalid or expired reset token');
        }

        if (! $reset->isValid()) {
            throw new InvalidCredentialsException('Token has expired or already been used');
        }

        $user = User::find($reset->user_id);

        if ($user === null) {
            throw new UsuarioNotFoundException('User not found');
        }

        $user->password = Hash::make($novaSenha);
        $user->temporary_password = false;
        $user->save();

        $reset->used = true;
        $reset->save();
    }

    public function validarToken(string $token): void
    {
        $reset = PasswordResetToken::query()
            ->where('token', $token)
            ->where('used', false)
            ->first();

        if ($reset === null || ! $reset->isValid()) {
            throw new InvalidCredentialsException('Invalid or expired reset token');
        }
    }

    public function alterarSenhaAdmin(int|string $id, string $novaSenha): void
    {
        $user = User::find($id);

        if ($user === null) {
            throw new UsuarioNotFoundException('User not found');
        }

        $user->password = Hash::make($novaSenha);
        $user->temporary_password = false;
        $user->save();
    }

    /**
     * Equivalente a UsuarioService.filtrar (MongoTemplate -> Eloquent).
     *
     * @param  array<string, mixed>  $filtro
     */
    public function filtrar(
        array $filtro,
        string $sort = 'created_at',
        string $direction = 'desc',
        int $page = 0,
        int $size = 10,
    ): LengthAwarePaginator {
        $query = User::query();

        if (isset($filtro['ativo']) && $filtro['ativo'] !== '') {
            $query->where('ativo', filter_var($filtro['ativo'], FILTER_VALIDATE_BOOLEAN));
        }

        foreach (['nome', 'email', 'telefone', 'crm'] as $campo) {
            if (! empty($filtro[$campo])) {
                $query->where($campo, 'like', '%'.$filtro[$campo].'%');
            }
        }

        foreach (['cargo', 'especialidade'] as $campo) {
            if (! empty($filtro[$campo])) {
                $query->where($campo, $filtro[$campo]);
            }
        }

        $mapaArrays = [
            'ativos' => 'ativo',
            'nomes' => 'nome',
            'emails' => 'email',
            'cargos' => 'cargo',
            'especialidades' => 'especialidade',
            'telefones' => 'telefone',
            'crms' => 'crm',
        ];

        foreach ($mapaArrays as $parametro => $coluna) {
            if (! empty($filtro[$parametro])) {
                $valores = (array) $filtro[$parametro];

                if ($coluna === 'ativo') {
                    $valores = array_map(
                        fn ($v) => filter_var($v, FILTER_VALIDATE_BOOLEAN),
                        $valores
                    );
                }

                $query->whereIn($coluna, $valores);
            }
        }

        if (! empty($filtro['buscaGenerica'])) {
            $termo = '%'.$filtro['buscaGenerica'].'%';
            $query->where(function ($q) use ($termo) {
                foreach (['nome', 'email', 'cargo', 'especialidade', 'telefone', 'crm'] as $campo) {
                    $q->orWhere($campo, 'like', $termo);
                }
            });
        }

        $colunaOrdenacao = match ($sort) {
            'dataCriacao' => 'created_at',
            'dataAtualizacao' => 'updated_at',
            'nome', 'email', 'cargo', 'especialidade', 'telefone', 'crm', 'ativo', 'id' => $sort,
            default => 'created_at',
        };

        $direction = strtolower($direction) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($colunaOrdenacao, $direction)->paginate($size, ['*'], 'page', $page + 1);
    }

    private function criarTokenReset(int $userId): string
    {
        $token = (string) Str::uuid();

        PasswordResetToken::create([
            'token' => $token,
            'user_id' => $userId,
            'expires_at' => now()->addHour(),
            'used' => false,
        ]);

        return $token;
    }

    private function urlReset(string $token): string
    {
        $base = config('app.frontend_reset_url', 'http://localhost:5173/resetarSenha');

        return $base.'?token='.$token;
    }
}
