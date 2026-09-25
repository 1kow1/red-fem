<?php

namespace App\Enums;

/**
 * Equivalente a org.redefem.anamnese.enums.Status.
 */
enum Status: string
{
    case PENDENTE = 'PENDENTE';
    case CANCELADA = 'CANCELADA';
    case CONCLUIDA = 'CONCLUIDA';
}
