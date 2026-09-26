<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFormularioRequest;
use App\Http\Resources\FormularioResource;
use App\Services\FormularioService;
use App\Support\QueryFilters;
use App\Support\SpringPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Equivalente a org.redefem.anamnese.controllers.FormularioController.
 *
 * Adaptação de autenticação: o Spring dependia do cookie `userId` e do
 * `@AuthenticationPrincipal` (JWT em cookie). Com Sanctum, o usuário é obtido
 * do token Bearer, então POST /form e o PATCH de liberação exigem autenticação.
 */
class FormularioController extends Controller
{
    public function __construct(private readonly FormularioService $service) {}

    /**
     * POST /form -> 201 sem corpo.
     */
    public function store(StoreFormularioRequest $request): Response
    {
        $user = $request->user();
        $data = $request->validated();
        $data['medicoId'] = $user->id;

        $this->service->criarFormulario(
            $data,
            $user->cargo->value,
            $user->especialidade?->value,
        );

        return response('', 201);
    }

    /**
     * GET /form/{id}
     */
    public function show(int|string $id): JsonResponse
    {
        $formulario = $this->service->buscar($id);

        return response()->json((new FormularioResource($formulario))->resolve(), 200);
    }

    /**
     * GET /form?page=&size=&liberadoParaUso=
     *
     * Quando não há resultados, o original devolvia corpo nulo (HTTP 200).
     */
    public function listar(Request $request): Response|JsonResponse
    {
        $page = max(0, (int) $request->query('page', 0));
        $size = max(1, (int) $request->query('size', 10));
        $liberado = $request->query('liberadoParaUso');

        $paginator = $this->service->buscarTodos(
            $page,
            $size,
            $liberado === null ? null : filter_var($liberado, FILTER_VALIDATE_BOOLEAN),
        );

        if ($paginator->isEmpty()) {
            return response('', 200);
        }

        return response()->json(
            SpringPage::fromPaginator($paginator, FormularioResource::collection($paginator->items())->resolve()),
            200,
        );
    }

    /**
     * GET /form/buscar
     */
    public function buscar(Request $request): JsonResponse
    {
        [$sort, $direction] = $this->parseSort($request);

        $page = max(0, (int) $request->query('page', 0));
        $size = max(1, (int) $request->query('size', 10));

        $paginator = $this->service->filtrar(QueryFilters::from($request), $sort, $direction, $page, $size);

        return response()->json(
            SpringPage::fromPaginator($paginator, FormularioResource::collection($paginator->items())->resolve()),
            200,
        );
    }

    /**
     * PATCH /form/{id}/liberado-para-uso?liberadoParaUso=
     */
    public function liberar(Request $request, int|string $id): Response
    {
        $request->validate([
            'liberadoParaUso' => ['required', 'in:true,false,1,0'],
        ]);

        $user = $request->user();

        $this->service->atualizarLiberadoParaUso(
            $id,
            $request->boolean('liberadoParaUso'),
            $user->especialidade?->value,
            $user->cargo->value,
        );

        return response('', 200);
    }

    /**
     * PATCH /form/{id}/toggle
     */
    public function toggle(int|string $id): Response
    {
        $this->service->toggleAtivo($id);

        return response('', 200);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parseSort(Request $request): array
    {
        $sort = $request->query('sort', 'versao,desc');

        if (is_array($sort)) {
            $sort = $sort[0] ?? 'versao,desc';
        }

        $partes = explode(',', (string) $sort);
        $campo = $partes[0] !== '' ? $partes[0] : 'versao';
        $direcao = $partes[1] ?? 'desc';

        return [$campo, $direcao];
    }
}
