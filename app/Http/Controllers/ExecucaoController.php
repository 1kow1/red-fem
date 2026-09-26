<?php

namespace App\Http\Controllers;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use App\Exceptions\IllegalOperationFormException;
use App\Http\Requests\StoreExecucaoRequest;
use App\Http\Requests\UpdateExecucaoRequest;
use App\Http\Resources\ExecucaoFormularioResource;
use App\Models\User;
use App\Services\ExecucaoFormularioService;
use App\Support\SpringPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Equivalente a org.redefem.anamnese.controllers.ExecucaoController.
 *
 * Adaptação de autenticação: o usuário vem do token Sanctum (o Spring usava
 *
 * @AuthenticationPrincipal). A especialidade ausente é representada como "N/A",
 * como no claim do JWT original.
 */
class ExecucaoController extends Controller
{
    public function __construct(private readonly ExecucaoFormularioService $service) {}

    /**
     * GET /exec?page=&size=&especialidade=&isLiberado=
     *
     * `especialidade` é obrigatória no original, mas não é usada no filtro.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'especialidade' => ['required', Rule::enum(Especialidade::class)],
            'isLiberado' => ['nullable', 'in:true,false,1,0'],
        ]);

        $page = max(0, (int) $request->query('page', 0));
        $size = max(1, (int) $request->query('size', 10));
        $isLiberado = $request->has('isLiberado') ? $request->boolean('isLiberado') : false;

        $paginator = $this->service->listar($page, $size, $isLiberado);

        return response()->json(
            SpringPage::fromPaginator($paginator, ExecucaoFormularioResource::collection($paginator->items())->resolve()),
            200,
        );
    }

    /**
     * POST /exec -> 201 sem corpo.
     */
    public function store(StoreExecucaoRequest $request): Response
    {
        $user = $request->user();

        $this->service->salvar(
            $request->validated(),
            $this->especialidade($user),
            $user->cargo->value,
        );

        return response('', 201);
    }

    /**
     * PUT /exec/{id}
     */
    public function update(UpdateExecucaoRequest $request, int|string $id): Response
    {
        $user = $request->user();
        $especialidade = $this->especialidade($user);
        $userRole = $user->cargo->value;

        // Checagem de especialidade do controller original.
        $execucao = $this->service->buscar($id);

        if ($especialidade !== null && $userRole !== 'ACADEMICO') {
            try {
                $userEspecialidade = Especialidade::from($especialidade);
            } catch (\ValueError) {
                throw new IllegalOperationFormException;
            }

            if ($execucao->formulario?->especialidade !== $userEspecialidade) {
                throw new IllegalOperationFormException;
            }
        }

        $data = $request->validated();
        $data['id'] = $id;

        $this->service->atualizar($data, $especialidade, $userRole);

        return response('', 200);
    }

    /**
     * GET /exec/{id}
     */
    public function show(int|string $id): JsonResponse
    {
        $execucao = $this->service->buscar($id);

        return response()->json((new ExecucaoFormularioResource($execucao))->resolve(), 200);
    }

    /**
     * PATCH /exec/{id} -> liberar.
     */
    public function liberar(Request $request, int|string $id): Response
    {
        $user = $request->user();

        $this->service->liberar($id, $this->especialidade($user), $user->cargo->value);

        return response('', 200);
    }

    /**
     * DELETE /exec/{id} -> 201 sem corpo (como no original).
     */
    public function destroy(Request $request, int|string $id): Response
    {
        $user = $request->user();

        if ($user->cargo->value === Cargo::RECEPCIONISTA->value) {
            throw new IllegalOperationFormException;
        }

        $this->service->deletar($id);

        return response('', 201);
    }

    private function especialidade(User $user): string
    {
        return $user->especialidade?->value ?? 'N/A';
    }
}
