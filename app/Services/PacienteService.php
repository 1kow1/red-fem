<?php

namespace App\Services;

use App\Enums\EstadoCivil;
use App\Exceptions\PacienteAlreadyExistsException;
use App\Exceptions\PacienteNotFoundException;
use App\Models\Consulta;
use App\Models\Paciente;
use App\Models\Pergunta;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Equivalente a org.redefem.anamnese.services.PacienteService.
 *
 * Regras preservadas:
 * - CPF único (400 "Cpf already exists");
 * - atualização preserva `ativo`; se o nome muda, propaga `paciente_nome`
 *   para todas as consultas do paciente (denormalização);
 * - `preencherEnunciadosPaciente` completa o enunciado das respostas a partir
 *   da tabela de perguntas (apenas em memória, para a saída da API).
 */
class PacienteService
{
    /**
     * Relações necessárias para serializar PacienteDTO.consultas.
     */
    private const RELACOES = [
        'consultas.medico',
        'consultas.execucaoFormulario.usuario',
        'consultas.execucaoFormulario.formulario.medico',
    ];

    public function criar(array $data): Paciente
    {
        $cpf = $data['cpf'];
        $email = $data['email'] ?? null;

        $paciente = Paciente::query()
            ->where('cpf', $cpf)
            // Só compara e-mail quando informado; `orWhere(email, null)` casaria
            // qualquer paciente sem e-mail.
            ->when($email !== null, fn ($query) => $query->orWhere('email', $email))
            ->first();

        if (empty($paciente)) {
            return Paciente::create([
                'nome' => $data['nome'],
                'sexo' => $data['sexo'],
                'cpf' => $cpf,
                'email' => $email,
                'telefone' => $data['telefone'] ?? null,
                'data_nascimento' => $data['dataDeNascimento'],
                'cidade' => $data['cidade'],
                'uf' => $data['uf'],
                'estado_civil' => EstadoCivil::from($data['estadoCivil']),
                'profissao' => $data['profissao'],
                'ativo' => $data['ativo'] ?? true,
            ]);
        }

        if ($cpf === $paciente->cpf) {
            throw new PacienteAlreadyExistsException('CPF já cadastrado');
        }

        throw new PacienteAlreadyExistsException('E-mail já cadastrado');
    }

    public function atualizar(array $data, int|string $id): Paciente
    {
        $paciente = Paciente::with(self::RELACOES)->find($id);

        if ($paciente === null) {
            throw new PacienteNotFoundException('Patient not found');
        }

        $newCpf = $data['cpf'];
        $newEmail = $data['email'] ?? null;

        $oldPatient = Paciente::query()
            ->where(function ($query) use ($newCpf, $newEmail) {
                $query->where('cpf', $newCpf);

                if ($newEmail !== null) {
                    $query->orWhere('email', $newEmail);
                }
            })
            ->whereKeyNot($paciente->id)
            ->first();

        if (empty($oldPatient)) {
            $nomeAntigo = $paciente->nome;

            $paciente->nome = $data['nome'];
            $paciente->email = $newEmail;
            $paciente->telefone = $data['telefone'] ?? null;
            $paciente->data_nascimento = $data['dataDeNascimento'];
            $paciente->estado_civil = EstadoCivil::from($data['estadoCivil']);
            $paciente->profissao = $data['profissao'];
            $paciente->cidade = $data['cidade'];
            $paciente->uf = $data['uf'];
            $paciente->sexo = $data['sexo'];
            $paciente->cpf = $newCpf;
            // `ativo` é preservado, como no serviço original.
            $paciente->save();

            if ($nomeAntigo !== $paciente->nome) {
                Consulta::query()
                    ->where('paciente_id', $paciente->id)
                    ->update(['paciente_nome' => $paciente->nome]);

                $paciente->load(self::RELACOES);
            }

            return $paciente;
        }

        if ($newCpf === $oldPatient->cpf) {
            throw new PacienteAlreadyExistsException('CPF já cadastrado');
        }

        throw new PacienteAlreadyExistsException('E-mail já cadastrado');
    }

    public function inativarOuAtivar(int|string $id): Paciente
    {
        $paciente = Paciente::find($id);

        if ($paciente === null) {
            throw new PacienteNotFoundException('Patient not found');
        }

        $paciente->ativo = ! $paciente->ativo;
        $paciente->save();

        return $paciente;
    }

    public function buscar(int|string $id): Paciente
    {
        $paciente = Paciente::with(self::RELACOES)->find($id);

        if ($paciente === null) {
            throw new PacienteNotFoundException('Patient not found');
        }

        $this->preencherEnunciados($paciente);

        return $paciente;
    }

    public function buscarTodos(int $page, int $size, ?bool $ativo): LengthAwarePaginator
    {
        $query = Paciente::query()->with(self::RELACOES);

        if ($ativo !== null) {
            $query->where('ativo', $ativo);
        }

        $paginator = $query->orderBy('nome', 'asc')->paginate($size, ['*'], 'page', $page + 1);

        $paginator->getCollection()->each(fn (Paciente $paciente) => $this->preencherEnunciados($paciente));

        return $paginator;
    }

    /**
     * Equivalente a PacienteService.filtrar (MongoTemplate -> Eloquent).
     *
     * @param  array<string, mixed>  $filtro
     */
    public function filtrar(
        array $filtro,
        string $sort = 'nome',
        string $direction = 'asc',
        int $page = 0,
        int $size = 10,
    ): LengthAwarePaginator {
        $query = Paciente::query()->with(self::RELACOES);

        $mapaArrays = [
            'nomes' => 'nome',
            'emails' => 'email',
            'telefones' => 'telefone',
            'cidades' => 'cidade',
            'ufs' => 'uf',
            'profissoes' => 'profissao',
            'sexos' => 'sexo',
            'cpfs' => 'cpf',
            'estadosCivil' => 'estado_civil',
        ];

        foreach ($mapaArrays as $parametro => $coluna) {
            if (! empty($filtro[$parametro])) {
                $query->whereIn($coluna, (array) $filtro[$parametro]);
            }
        }

        if (! empty($filtro['ativo'])) {
            $valores = array_map(
                fn ($v) => filter_var($v, FILTER_VALIDATE_BOOLEAN),
                (array) $filtro['ativo']
            );
            $query->whereIn('ativo', $valores);
        }

        if (! empty($filtro['nascimentoInicio']) && ! empty($filtro['nascimentoFim'])) {
            $query->whereBetween('data_nascimento', [
                $filtro['nascimentoInicio'],
                $filtro['nascimentoFim'],
            ]);
        }

        if (! empty($filtro['buscaGenerica'])) {
            $termo = '%'.$filtro['buscaGenerica'].'%';
            $query->where(function ($q) use ($termo) {
                foreach (['nome', 'email', 'telefone', 'cpf', 'cidade', 'profissao'] as $campo) {
                    $q->orWhere($campo, 'like', $termo);
                }
            });
        }

        $colunaOrdenacao = match ($sort) {
            'dataDeNascimento' => 'data_nascimento',
            'estadoCivil' => 'estado_civil',
            'nome', 'email', 'telefone', 'cidade', 'uf', 'profissao', 'sexo', 'cpf', 'ativo', 'id' => $sort,
            default => 'nome',
        };

        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $paginator = $query
            ->orderBy($colunaOrdenacao, $direction)
            ->paginate($size, ['*'], 'page', $page + 1);

        $paginator->getCollection()->each(fn (Paciente $paciente) => $this->preencherEnunciados($paciente));

        return $paginator;
    }

    /**
     * Completa, em memória, o enunciado das respostas que possuem apenas o
     * `perguntaId`. Equivalente a preencherEnunciadosPaciente.
     */
    private function preencherEnunciados(Paciente $paciente): void
    {
        $execucoes = [];

        foreach ($paciente->consultas as $consulta) {
            if ($consulta->execucaoFormulario !== null) {
                $execucoes[] = $consulta->execucaoFormulario;
            }
        }

        if ($execucoes === []) {
            return;
        }

        $idsPendentes = [];

        foreach ($execucoes as $execucao) {
            foreach ($execucao->respostas ?? [] as $resposta) {
                $perguntaId = $resposta['perguntaId'] ?? null;
                $enunciado = $resposta['enunciado'] ?? null;

                if ($perguntaId !== null && ($enunciado === null || $enunciado === '' || $enunciado === 'null')) {
                    $idsPendentes[$perguntaId] = true;
                }
            }
        }

        if ($idsPendentes === []) {
            return;
        }

        $enunciados = Pergunta::query()
            ->whereIn('id', array_keys($idsPendentes))
            ->pluck('enunciado', 'id');

        foreach ($execucoes as $execucao) {
            $respostas = $execucao->respostas ?? [];

            foreach ($respostas as $indice => $resposta) {
                $perguntaId = $resposta['perguntaId'] ?? null;
                $enunciado = $resposta['enunciado'] ?? null;

                if ($perguntaId === null || ($enunciado !== null && $enunciado !== '' && $enunciado !== 'null')) {
                    continue;
                }

                $respostas[$indice]['enunciado'] = $enunciados[$perguntaId] ?? 'Pergunta não encontrada';
            }

            // Mutação apenas em memória para a serialização (não persiste).
            $execucao->respostas = $respostas;
        }
    }
}
