<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminChangePasswordRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\StoreUsuarioRequest;
use App\Http\Requests\ToggleUsuarioRequest;
use App\Http\Requests\UpdateUsuarioRequest;
use App\Http\Resources\UsuarioResource;
use App\Services\UsuarioService;
use App\Support\QueryFilters;
use App\Support\SpringPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Equivalente a org.redefem.anamnese.controllers.UsuarioController.
 */
class UsuarioController extends Controller
{
    public function __construct(private readonly UsuarioService $service) {}

    /**
     * POST /users -> 201 { "url": ... }
     */
    public function store(StoreUsuarioRequest $request): JsonResponse
    {
        $url = $this->service->criar($request->validated());

        return response()->json(['url' => $url], 201);
    }

    /**
     * PUT /users/{id}
     */
    public function update(UpdateUsuarioRequest $request, int|string $id): JsonResponse
    {
        $user = $this->service->atualizar($request->validated(), $id);

        return response()->json((new UsuarioResource($user))->resolve(), 200);
    }

    /**
     * PATCH /users (RequestData { id, especialidade }) -> alterna `ativo`.
     */
    public function toggleAtivo(ToggleUsuarioRequest $request): JsonResponse
    {
        $this->service->inativarOuAtivar($request->input('id'));

        return response()->json('Usuário atualizado com sucesso', 200);
    }

    /**
     * POST /users/forgot-password
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->service->solicitarResetSenha((string) $request->input('email'));

        return response()->json(['message' => 'Password reset email sent successfully'], 200);
    }

    /**
     * POST /users/reset-password
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->service->resetarSenhaComToken(
            (string) $request->input('token'),
            (string) $request->input('senha'),
        );

        return response()->json(['message' => 'Password reset successfully'], 200);
    }

    /**
     * GET /users/validate-token?token=...
     */
    public function validateToken(Request $request): JsonResponse
    {
        $this->service->validarToken((string) $request->query('token'));

        return response()->json(['message' => 'Token is valid'], 200);
    }

    /**
     * GET /users/check?id=... (no-op no original).
     */
    public function check(Request $request): Response
    {
        return response('', 200);
    }

    /**
     * GET /users/{id}
     */
    public function show(int|string $id): JsonResponse
    {
        $user = $this->service->buscar($id);

        return response()->json((new UsuarioResource($user))->resolve(), 200);
    }

    /**
     * GET /users/buscar
     *
     * Paginação no formato Page<T> do Spring. `page` é base 0.
     */
    public function buscar(Request $request): JsonResponse
    {
        [$sort, $direction] = $this->parseSort($request);

        $page = max(0, (int) $request->query('page', 0));
        $size = max(1, (int) $request->query('size', 10));

        $paginator = $this->service->filtrar(QueryFilters::from($request), $sort, $direction, $page, $size);

        $content = UsuarioResource::collection($paginator->items())->resolve();

        return response()->json(SpringPage::fromPaginator($paginator, $content), 200);
    }

    /**
     * PATCH /users/{id}/change-password
     */
    public function changePassword(AdminChangePasswordRequest $request, int|string $id): JsonResponse
    {
        $this->service->alterarSenhaAdmin($id, (string) $request->input('senha'));

        return response()->json(['message' => 'Password changed successfully'], 200);
    }

    /**
     * Interpreta `sort` no formato do Spring (`?sort=dataCriacao,desc`).
     * Padrão do @PageableDefault: dataCriacao DESC.
     *
     * @return array{0: string, 1: string}
     */
    private function parseSort(Request $request): array
    {
        $sort = $request->query('sort', 'dataCriacao,desc');

        if (is_array($sort)) {
            $sort = $sort[0] ?? 'dataCriacao,desc';
        }

        $partes = explode(',', (string) $sort);
        $campo = $partes[0] !== '' ? $partes[0] : 'dataCriacao';
        $direcao = $partes[1] ?? 'desc';

        return [$campo, $direcao];
    }
}
