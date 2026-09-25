<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePacienteRequest;
use App\Http\Requests\TogglePacienteRequest;
use App\Http\Requests\UpdatePacienteRequest;
use App\Http\Resources\PacienteResource;
use App\Services\PacienteService;
use App\Support\QueryFilters;
use App\Support\SpringPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Equivalente a org.redefem.anamnese.controllers.PacienteController.
 *
 * No SecurityConfig do Spring, /pacientes/** era permitAll (sem autenticação).
 * Esse comportamento é preservado.
 */
class PacienteController extends Controller
{
    public function __construct(private readonly PacienteService $service) {}

    /**
     * POST /pacientes -> 201 sem corpo.
     */
    public function store(StorePacienteRequest $request): Response
    {
        $this->service->criar($request->validated());

        return response('', 201);
    }

    /**
     * PUT /pacientes/{id}
     */
    public function update(UpdatePacienteRequest $request, int|string $id): JsonResponse
    {
        $paciente = $this->service->atualizar($request->validated(), $id);

        return response()->json((new PacienteResource($paciente))->resolve(), 200);
    }

    /**
     * PATCH /pacientes -> alterna `ativo`.
     */
    public function toggleAtivo(TogglePacienteRequest $request): JsonResponse
    {
        $this->service->inativarOuAtivar($request->input('id'));

        return response()->json('Paciente atualizado com sucesso', 200);
    }

    /**
     * GET /pacientes/{id}
     */
    public function show(int|string $id): JsonResponse
    {
        $paciente = $this->service->buscar($id);

        return response()->json((new PacienteResource($paciente))->resolve(), 200);
    }

    /**
     * GET /pacientes/listar?page=&size=&ativo=
     */
    public function listar(Request $request): JsonResponse
    {
        $page = max(0, (int) $request->query('page', 0));
        $size = max(1, (int) $request->query('size', 10));
        $ativo = $request->query('ativo');

        $paginator = $this->service->buscarTodos(
            $page,
            $size,
            $ativo === null ? null : filter_var($ativo, FILTER_VALIDATE_BOOLEAN),
        );

        return response()->json(
            SpringPage::fromPaginator($paginator, PacienteResource::collection($paginator->items())->resolve()),
            200,
        );
    }

    /**
     * GET /pacientes/buscar
     */
    public function buscar(Request $request): JsonResponse
    {
        [$sort, $direction] = $this->parseSort($request);

        $page = max(0, (int) $request->query('page', 0));
        $size = max(1, (int) $request->query('size', 10));

        $paginator = $this->service->filtrar(QueryFilters::from($request), $sort, $direction, $page, $size);

        return response()->json(
            SpringPage::fromPaginator($paginator, PacienteResource::collection($paginator->items())->resolve()),
            200,
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parseSort(Request $request): array
    {
        $sort = $request->query('sort', 'nome,asc');

        if (is_array($sort)) {
            $sort = $sort[0] ?? 'nome,asc';
        }

        $partes = explode(',', (string) $sort);
        $campo = $partes[0] !== '' ? $partes[0] : 'nome';
        $direcao = $partes[1] ?? 'asc';

        return [$campo, $direcao];
    }
}
