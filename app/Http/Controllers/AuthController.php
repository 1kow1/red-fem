<?php

namespace App\Http\Controllers;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use App\Exceptions\BadRequestException;
use App\Exceptions\UserAlreadyExistException;
use App\Http\Middleware\TokenFromCookie;
use App\Http\Requests\ChangeOwnPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UsuarioResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

/**
 * Equivalente a org.redefem.anamnese.controllers.AuthController.
 *
 * Adaptação de autenticação aprovada: em vez de JWT em cookie httpOnly, o
 * Laravel Sanctum emite um Bearer token, devolvido no corpo da resposta.
 */
class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    /**
     * POST /login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::query()->where('email', $request->input('email'))->first();

        if ($user === null) {
            throw new UserAlreadyExistException('Invalid email,user not found');
        }

        if (! $user->ativo) {
            throw new UserAlreadyExistException('User account is disabled');
        }

        $this->authService->verificarSenha((string) $request->input('senha'), $user);

        return $this->respostaAutenticada($user, 'Login bem-sucedido!', 200);
    }

    /**
     * Endpoint de conveniência (não existe no Spring): cadastro + login imediato.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $cargo = Cargo::from($data['cargo']);
        $email = $data['email'];
        $crm = $data['crm'] ?? null;

        $existente = User::query()
            ->where('email', $email)
            ->when($crm !== null, fn ($q) => $q->orWhere('crm', $crm))
            ->first();

        if ($existente !== null) {
            if ($existente->crm !== null && $existente->crm === $crm) {
                throw new UserAlreadyExistException('Crm already exists');
            }

            throw new UserAlreadyExistException('Email already exists');
        }

        $user = User::create([
            'nome' => $data['nome'],
            'email' => $email,
            'password' => Hash::make($data['senha']),
            'crm' => $crm,
            'telefone' => $data['telefone'] ?? null,
            'cargo' => $cargo,
            'especialidade' => ! empty($data['especialidade'])
                ? Especialidade::from($data['especialidade'])
                : null,
            'ativo' => true,
            'temporary_password' => false,
        ]);

        return $this->respostaAutenticada($user, 'Usuário registrado com sucesso!', 201);
    }

    /**
     * POST /login/logout
     */
    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()?->delete();

        return response('Logout realizado com sucesso!', 200)
            ->withoutCookie(TokenFromCookie::COOKIE);
    }

    /**
     * GET /login/me
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json((new UsuarioResource($request->user()))->resolve(), 200);
    }

    /**
     * PUT /login/me
     */
    public function updateMe(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $novoEmail = (string) $request->input('email');

        if ($user->email !== $novoEmail && User::query()->where('email', $novoEmail)->exists()) {
            throw new UserAlreadyExistException('Email already exists');
        }

        $user->nome = $request->input('nome');
        $user->email = $novoEmail;
        $user->telefone = $request->input('telefone');
        $user->save();

        return response()->json((new UsuarioResource($user))->resolve(), 200);
    }

    /**
     * PATCH /login/me/change-password
     */
    public function changePassword(ChangeOwnPasswordRequest $request): Response
    {
        $user = $request->user();

        try {
            $this->authService->verificarSenha((string) $request->input('senhaAtual'), $user);
        } catch (BadRequestException) {
            throw new BadRequestException('Current password is incorrect');
        }

        $user->password = Hash::make((string) $request->input('novaSenha'));
        $user->save();

        return response('Password changed successfully', 200);
    }

    /**
     * Monta o AuthResponse do Spring (id, nome, email, cargo, especialidade,
     * telefone, crm, ativo, message) acrescido do Bearer token.
     *
     * @return array<string, mixed>
     */
    /**
     * Devolve o token no corpo (clientes Bearer) e também em cookie httpOnly,
     * como o Spring fazia com o JWT, para o front autenticar via cookie.
     */
    private function respostaAutenticada(User $user, string $message, int $status): JsonResponse
    {
        $token = $user->createToken('api-token')->plainTextToken;

        $body = array_merge(
            (new UsuarioResource($user))->resolve(),
            ['message' => $message, 'token' => $token]
        );

        return response()->json($body, $status)->cookie(
            TokenFromCookie::COOKIE,
            $token,
            (int) config('session.lifetime'),
            '/',
            config('session.domain'),
            (bool) config('session.secure'),
            true,
            false,
            config('session.same_site', 'lax'),
        );
    }
}
