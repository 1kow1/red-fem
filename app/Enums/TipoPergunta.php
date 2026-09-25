<?php

namespace App\Enums;

/**
 * Equivalente a org.redefem.anamnese.enums.TipoPergunta.
 */
enum TipoPergunta: string
{
    case MULTIPLA_ESCOLHA = 'MULTIPLA_ESCOLHA';
    case TEXTUAL = 'TEXTUAL';
    case DICOTOMICA = 'DICOTOMICA';
    case SELECAO_UNICA = 'SELECAO_UNICA';
}
