<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreConsultaRequest;
use App\Http\Requests\UpdateConsultaRequest;
use App\Http\Resources\ConsultaResource;
use App\Services\ConsultaService;
use App\Support\QueryFilters;
use App\Support\SpringPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Equivalente a org.redefem.anamnese.controllers.ConsultaController.
 *
 * No SecurityConfig do Spring, /consultas/** era permitAll (sem autenticação).
 */
class ConsultaController extends Controller
{
    public function __construct(private readonly ConsultaService $service) {}

    /**
     * POST /consultas -> 201 sem corpo.
     */
    public function store(StoreConsultaRequest $request): Response
    {
        $this->service->criar($request->validated());

        return response('', 201);
    }

    /**
     * PUT /consultas/{id}
     */
    public function update(UpdateConsultaRequest $request, int|string $id): JsonResponse
    {
        $consulta = $this->service->atualizar($request->validated(), $id);

        return response()->json((new ConsultaResource($consulta))->resolve(), 200);
    }

    /**
     * PATCH /consultas/{id} -> 204 sem corpo.
     */
    public function cancelar(int|string $id): Response
    {
        $this->service->cancelar($id);

        return response('', 204);
    }

    /**
     * GET /consultas/{id}
     */
    public function show(int|string $id): JsonResponse
    {
        $consulta = $this->service->buscar($id);

        return response()->json((new ConsultaResource($consulta))->resolve(), 200);
    }

    /**
     * GET /consultas/listar?page=&size=
     */
    public function listar(Request $request): JsonResponse
    {
        $page = max(0, (int) $request->query('page', 0));
        $size = max(1, (int) $request->query('size', 10));

        $paginator = $this->service->buscarTodos($page, $size);

        return response()->json(
            SpringPage::fromPaginator($paginator, ConsultaResource::collection($paginator->items())->resolve()),
            200,
        );
    }

    /**
     * GET /consultas/buscar
     */
    public function buscar(Request $request): JsonResponse
    {
        [$sort, $direction] = $this->parseSort($request);

        $page = max(0, (int) $request->query('page', 0));
        $size = max(1, (int) $request->query('size', 10));

        $paginator = $this->service->filtrar(QueryFilters::from($request), $sort, $direction, $page, $size);

        return response()->json(
            SpringPage::fromPaginator($paginator, ConsultaResource::collection($paginator->items())->resolve()),
            200,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parseSort(Request $request): array
    {
        $sort = $request->query('sort', 'dataHora,asc');

        if (is_array($sort)) {
            $sort = $sort[0] ?? 'dataHora,asc';
        }

        $partes = explode(',', (string) $sort);
        $campo = $partes[0] !== '' ? $partes[0] : 'dataHora';
        $direcao = $partes[1] ?? 'asc';

        return [$campo, $direcao];
    }
}
