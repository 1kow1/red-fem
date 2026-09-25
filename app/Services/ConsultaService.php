<?php

namespace App\Services;

use App\Enums\Status;
use App\Exceptions\ConsultaNotFoundException;
use App\Exceptions\PacienteNotFoundException;
use App\Exceptions\UsuarioNotFoundException;
use App\Models\Consulta;
use App\Models\Paciente;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

/**
 * Equivalente a org.redefem.anamnese.services.ConsultaService.
 *
 * Regras preservadas:
 * - criação exige paciente e médico; status inicial PENDENTE e
 *   `pacienteNome` denormalizado;
 * - atualização preserva o `status` e mantém `dataHora` anterior quando não
 *   informada;
 * - cancelamento define status CANCELADA e ativo = false.
 *
 * Decisão de migração: no MongoDB a consulta também era adicionada à lista
 * DBRef do paciente; no MySQL o vínculo é derivado de consultas.paciente_id,
 * portanto essa etapa não existe.
 */
class ConsultaService
{
    private const RELACOES = [
        'medico',
        'execucaoFormulario.usuario',
        'execucaoFormulario.formulario.medico',
    ];

    private const TIMEZONE = 'America/Sao_Paulo';

    public function criar(array $data): Consulta
    {
        $paciente = Paciente::find($data['patientId']);

        if ($paciente === null) {
            throw new PacienteNotFoundException;
        }

        $medico = User::find($data['medicoId']);

        if ($medico === null) {
            throw new UsuarioNotFoundException;
        }

        return Consulta::create([
            'paciente_id' => $paciente->id,
            'medico_id' => $medico->id,
            'paciente_nome' => $paciente->nome,
            'data_hora' => Carbon::parse($data['dataHora'])->utc(),
            'tipo_consulta' => $data['tipoConsulta'],
            'ativo' => $data['ativo'] ?? true,
            'status' => Status::PENDENTE,
        ]);
    }

    public function atualizar(array $data, int|string $id): Consulta
    {
        $consulta = Consulta::with(self::RELACOES)->find($id);

        if ($consulta === null) {
            throw new ConsultaNotFoundException;
        }

        $medico = User::find($data['medicoId']);

        if ($medico === null) {
            throw new UsuarioNotFoundException;
        }

        $paciente = Paciente::find($data['patientId']);

        if ($paciente === null) {
            throw new PacienteNotFoundException;
        }

        if (! empty($data['dataHora'])) {
            $consulta->data_hora = Carbon::parse($data['dataHora'])->utc();
        }

        $consulta->tipo_consulta = $data['tipoConsulta'];
        $consulta->ativo = $data['ativo'] ?? true;
        $consulta->medico_id = $medico->id;
        $consulta->paciente_id = $paciente->id;
        $consulta->paciente_nome = $paciente->nome;
        // `status` é preservado, como no serviço original.
        $consulta->save();

        $consulta->load(self::RELACOES);

        return $consulta;
    }

    public function cancelar(int|string $id): Consulta
    {
        $consulta = Consulta::find($id);

        if ($consulta === null) {
            throw new ConsultaNotFoundException;
        }

        $consulta->status = Status::CANCELADA;
        $consulta->ativo = false;
        $consulta->save();

        return $consulta;
    }

    public function buscar(int|string $id): Consulta
    {
        $consulta = Consulta::with(self::RELACOES)->find($id);

        if ($consulta === null) {
            throw new ConsultaNotFoundException;
        }

        return $consulta;
    }

    public function buscarTodos(int $page, int $size): LengthAwarePaginator
    {
        return Consulta::query()
            ->with(self::RELACOES)
            ->orderBy('data_hora', 'asc')
            ->paginate($size, ['*'], 'page', $page + 1);
    }

    /**
     * Equivalente a ConsultaService.filtrar (MongoTemplate -> Eloquent).
     *
     * @param  array<string, mixed>  $filtro
     */
    public function filtrar(
        array $filtro,
        string $sort = 'dataHora',
        string $direction = 'asc',
        int $page = 0,
        int $size = 10,
    ): LengthAwarePaginator {
        $query = Consulta::query()->with(self::RELACOES);

        if (! empty($filtro['ativo'])) {
            $valores = array_map(
                fn ($v) => filter_var($v, FILTER_VALIDATE_BOOLEAN),
                (array) $filtro['ativo']
            );
            $query->whereIn('ativo', $valores);
        }

        // Especialidades: filtra consultas cujo médico tenha a especialidade.
        // Equivale a buscar os médicos e filtrar por usuario.$id no Spring.
        if (! empty($filtro['especialidades'])) {
            $especialidades = (array) $filtro['especialidades'];
            $query->whereHas('medico', fn ($q) => $q->whereIn('especialidade', $especialidades));
        }

        foreach ([
            'status' => 'status',
            'tiposConsulta' => 'tipo_consulta',
            'pacientesNomes' => 'paciente_nome',
            'pacienteIds' => 'paciente_id',
            'medicoIds' => 'medico_id',
        ] as $parametro => $coluna) {
            if (! empty($filtro[$parametro])) {
                $query->whereIn($coluna, (array) $filtro[$parametro]);
            }
        }

        if (! empty($filtro['dataInicio'])) {
            $query->where(
                'data_hora',
                '>=',
                Carbon::parse($filtro['dataInicio'], self::TIMEZONE)->startOfDay()->utc()
            );
        }

        if (! empty($filtro['dataFim'])) {
            $query->where(
                'data_hora',
                '<=',
                Carbon::parse($filtro['dataFim'], self::TIMEZONE)->endOfDay()->utc()
            );
        }

        if (! empty($filtro['buscaGenerica'])) {
            $termo = '%'.$filtro['buscaGenerica'].'%';
            $query->where(function ($q) use ($termo) {
                $q->where('paciente_nome', 'like', $termo)
                    ->orWhere('tipo_consulta', 'like', $termo);
            });
        }

        $colunaOrdenacao = match ($sort) {
            'pacienteNome' => 'paciente_nome',
            'tipoConsulta' => 'tipo_consulta',
            'dataHora' => 'data_hora',
            'status', 'ativo', 'id', 'paciente_id', 'medico_id' => $sort,
            default => 'data_hora',
        };

        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        return $query
            ->orderBy($colunaOrdenacao, $direction)
            ->paginate($size, ['*'], 'page', $page + 1);
    }
}
