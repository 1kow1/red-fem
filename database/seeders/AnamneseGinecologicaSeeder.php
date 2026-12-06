<?php

namespace Database\Seeders;

use App\Enums\Cargo;
use App\Enums\Especialidade;
use App\Models\Formulario;
use App\Models\User;
use App\Services\FormularioService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seed de teste local: formulário de anamnese ginecológica vinculado ao
 * primeiro médico ativo de GINECOLOGIA já existente no banco.
 *
 * Uso: php artisan db:seed --class=AnamneseGinecologicaSeeder
 *
 * O formulário é criado pelo FormularioService (mesmo fluxo do POST da API).
 * Executar de novo não duplica: se já existir um formulário com o mesmo título
 * para o médico, nada é feito.
 *
 * Conteúdo baseado em:
 * - Ministério da Saúde. Protocolos da Atenção Básica: Saúde das Mulheres (2016).
 * - Ministério da Saúde. Cadernos de Atenção Básica nº 13 — Controle dos
 *   Cânceres do Colo do Útero e da Mama (2ª ed., 2013).
 * - INCA. Diretrizes Brasileiras para o Rastreamento do Câncer do Colo do Útero (2016)
 *   e Diretrizes para a Detecção Precoce do Câncer de Mama no Brasil (2015).
 * - FIGO. Sistemas 1 e 2 para sangramento uterino anormal (Munro et al., 2018):
 *   parâmetros de frequência, duração e volume do fluxo.
 * - OMS. Critérios Médicos de Elegibilidade para Uso de Anticoncepcionais (5ª ed., 2015):
 *   tabagismo, enxaqueca com aura, trombose e hipertensão.
 */
class AnamneseGinecologicaSeeder extends Seeder
{
    public const TITULO = 'Anamnese Ginecológica';

    public function run(FormularioService $service): void
    {
        $medico = User::query()
            ->where('cargo', Cargo::MEDICO)
            ->where('especialidade', Especialidade::GINECOLOGIA)
            ->where('ativo', true)
            ->orderBy('id')
            ->first();

        if ($medico === null) {
            $this->command?->error('Nenhum médico ativo de GINECOLOGIA encontrado no banco.');

            return;
        }

        $jaExiste = Formulario::query()
            ->where('titulo', self::TITULO)
            ->where('medico_id', $medico->id)
            ->exists();

        if ($jaExiste) {
            $this->command?->warn('Formulário "'.self::TITULO.'" já existe para '.$medico->nome.'; nada a fazer.');

            return;
        }

        $perguntas = [];

        foreach ($this->perguntas() as $i => [$tipo, $enunciado, $alternativas]) {
            $perguntas[] = [
                'isNova' => true,
                'enunciado' => $enunciado,
                'tipo' => $tipo,
                'posicao' => $i + 1,
                'alternativas' => array_map(
                    fn (string $texto, int $j) => ['texto' => $texto, 'posicao' => $j + 1],
                    $alternativas,
                    array_keys($alternativas),
                ),
            ];
        }

        $formulario = DB::transaction(fn () => $service->criarFormulario([
            'titulo' => self::TITULO,
            'descricao' => 'Anamnese ginecológica completa: queixa, história menstrual, '
                .'obstétrica, sexual e contraceptiva, rastreamento, antecedentes e hábitos.',
            'especialidade' => Especialidade::GINECOLOGIA->value,
            'medicoId' => $medico->id,
            'liberadoParaUso' => true,
            'perguntas' => $perguntas,
        ], Cargo::MEDICO->value, Especialidade::GINECOLOGIA->value));

        $this->command?->info(sprintf(
            'Formulário #%d "%s" criado com %d perguntas para %s.',
            $formulario->id,
            self::TITULO,
            count($perguntas),
            $medico->nome,
        ));
    }

    /**
     * @return list<array{0: string, 1: string, 2: list<string>}>
     */
    private function perguntas(): array
    {
        $simNao = ['SIM', 'NÃO'];

        return [
            // Queixa e história da doença atual
            ['TEXTUAL', 'Qual o motivo da consulta (queixa principal)?', []],
            ['TEXTUAL', 'Descreva a história da queixa atual: início, duração, evolução e o que melhora ou piora.', []],

            // História menstrual (parâmetros FIGO)
            ['TEXTUAL', 'Com quantos anos menstruou pela primeira vez (menarca)?', []],
            ['TEXTUAL', 'Qual a data da última menstruação (DUM)?', []],
            ['SELECAO_UNICA', 'Com que frequência a menstruação vem (intervalo entre o início de um ciclo e o do próximo)?', [
                'Menos de 24 dias',
                'Entre 24 e 38 dias',
                'Mais de 38 dias',
                'Irregular / imprevisível',
                'Não menstrua atualmente',
            ]],
            ['SELECAO_UNICA', 'Quantos dias dura a menstruação?', [
                'Até 8 dias',
                'Mais de 8 dias',
                'Não menstrua atualmente',
            ]],
            ['SELECAO_UNICA', 'Como você considera o volume do fluxo menstrual?', [
                'Leve',
                'Normal',
                'Intenso (precisa trocar o absorvente com muita frequência, perde coágulos ou o fluxo atrapalha as atividades)',
                'Não menstrua atualmente',
            ]],
            ['MULTIPLA_ESCOLHA', 'Apresenta algum destes sintomas relacionados à menstruação?', [
                'Cólica menstrual (dismenorreia)',
                'Sangramento entre as menstruações',
                'Sangramento após relação sexual',
                'Sintomas pré-menstruais (irritabilidade, inchaço, dor nas mamas)',
                'Nenhum',
            ]],

            // Climatério / menopausa
            ['DICOTOMICA', 'Está há 12 meses ou mais sem menstruar (menopausa)?', $simNao],
            ['DICOTOMICA', 'Teve algum sangramento vaginal depois da menopausa?', $simNao],
            ['MULTIPLA_ESCOLHA', 'Apresenta algum destes sintomas do climatério?', [
                'Ondas de calor (fogachos)',
                'Suor noturno',
                'Secura vaginal',
                'Alterações do sono',
                'Alterações de humor',
                'Diminuição da libido',
                'Nenhum',
            ]],
            ['DICOTOMICA', 'Faz uso de terapia hormonal?', $simNao],

            // História obstétrica
            ['TEXTUAL', 'Quantas gestações teve? Informe o número de partos normais, cesáreas e abortos (G_ P_ A_).', []],
            ['TEXTUAL', 'Com que idade teve o primeiro filho?', []],
            ['DICOTOMICA', 'Amamentou?', $simNao],
            ['MULTIPLA_ESCOLHA', 'Teve alguma destas complicações em gestações anteriores?', [
                'Pressão alta / pré-eclâmpsia',
                'Diabetes gestacional',
                'Parto prematuro',
                'Hemorragia pós-parto',
                'Gravidez ectópica',
                'Nenhuma',
                'Nunca engravidou',
            ]],

            // Vida sexual e contracepção
            ['DICOTOMICA', 'Tem vida sexual ativa?', $simNao],
            ['TEXTUAL', 'Com que idade teve a primeira relação sexual?', []],
            ['DICOTOMICA', 'Sente dor durante a relação sexual (dispareunia)?', $simNao],
            ['MULTIPLA_ESCOLHA', 'Qual método contraceptivo usa atualmente?', [
                'Nenhum',
                'Pílula combinada',
                'Pílula só de progestagênio',
                'Injetável mensal',
                'Injetável trimestral',
                'DIU de cobre',
                'DIU hormonal',
                'Implante subdérmico',
                'Preservativo masculino ou feminino',
                'Laqueadura',
                'Vasectomia do parceiro',
                'Outro',
            ]],
            ['SELECAO_UNICA', 'Usa preservativo nas relações sexuais?', [
                'Sempre',
                'Às vezes',
                'Nunca',
            ]],
            ['MULTIPLA_ESCOLHA', 'Já teve alguma infecção sexualmente transmissível (IST)?', [
                'Sífilis',
                'HIV',
                'Hepatite B',
                'Hepatite C',
                'HPV / verrugas genitais',
                'Herpes genital',
                'Clamídia ou gonorreia',
                'Tricomoníase',
                'Nunca teve',
                'Não sabe',
            ]],

            // Queixas ginecológicas e mamárias
            ['MULTIPLA_ESCOLHA', 'Apresenta atualmente algum destes sintomas?', [
                'Corrimento vaginal',
                'Coceira ou ardor na vulva',
                'Odor vaginal',
                'Dor pélvica',
                'Sangramento fora do período menstrual',
                'Nódulo ou dor nas mamas',
                'Saída de secreção pelo mamilo',
                'Perda involuntária de urina',
                'Sensação de "bola" na vagina',
                'Ardor ao urinar',
                'Nenhum',
            ]],

            // Rastreamento (INCA / MS)
            ['SELECAO_UNICA', 'Quando fez o último exame preventivo (Papanicolau)?', [
                'Há menos de 1 ano',
                'Entre 1 e 3 anos',
                'Há mais de 3 anos',
                'Nunca fez',
                'Não sabe',
            ]],
            ['DICOTOMICA', 'Já teve algum resultado alterado no preventivo?', $simNao],
            ['SELECAO_UNICA', 'É vacinada contra o HPV?', [
                'Sim, esquema completo',
                'Sim, esquema incompleto',
                'Não',
                'Não sabe',
            ]],
            ['SELECAO_UNICA', 'Quando fez a última mamografia?', [
                'Há menos de 1 ano',
                'Entre 1 e 2 anos',
                'Há mais de 2 anos',
                'Nunca fez',
                'Não sabe',
            ]],

            // Antecedentes pessoais (inclui critérios de elegibilidade da OMS)
            ['MULTIPLA_ESCOLHA', 'Tem ou já teve alguma destas doenças?', [
                'Hipertensão',
                'Diabetes',
                'Doença da tireoide',
                'Trombose ou embolia',
                'Enxaqueca com aura',
                'Doença do coração',
                'Câncer',
                'Depressão ou ansiedade',
                'Nenhuma',
            ]],
            ['TEXTUAL', 'Já fez alguma cirurgia? Quais (inclusive ginecológicas)?', []],
            ['TEXTUAL', 'Quais medicamentos usa atualmente?', []],
            ['TEXTUAL', 'Tem alergia a algum medicamento ou substância? Quais?', []],

            // Antecedentes familiares (critérios de alto risco do MS/INCA)
            ['MULTIPLA_ESCOLHA', 'Há casos de câncer na família?', [
                'Mama em mãe, irmã ou filha antes dos 50 anos',
                'Mama em mãe, irmã ou filha após os 50 anos',
                'Mama bilateral em parente de primeiro grau',
                'Mama em homem da família',
                'Ovário',
                'Colo do útero',
                'Endométrio (corpo do útero)',
                'Intestino (colorretal)',
                'Nenhum',
                'Não sabe',
            ]],

            // Hábitos de vida
            ['SELECAO_UNICA', 'Você fuma?', [
                'Nunca fumou',
                'Fuma atualmente',
                'Ex-fumante',
            ]],
            ['SELECAO_UNICA', 'Com que frequência consome bebida alcoólica?', [
                'Não bebe',
                'Ocasionalmente',
                'Semanalmente',
                'Diariamente',
            ]],
            ['DICOTOMICA', 'Pratica pelo menos 150 minutos de atividade física por semana?', $simNao],

            // Violência (Protocolos da Atenção Básica: Saúde das Mulheres)
            ['DICOTOMICA', 'Sofre ou já sofreu algum tipo de violência (física, psicológica ou sexual)?', $simNao],
        ];
    }
}
