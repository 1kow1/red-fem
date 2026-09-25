<?php

namespace App\Enums;

/**
 * Equivalente a org.redefem.anamnese.enums.Cargo.
 * Os valores são serializados exatamente como no Spring (nome do enum).
 */
enum Cargo: string
{
    case ADMINISTRADOR = 'ADMINISTRADOR';
    case RECEPCIONISTA = 'RECEPCIONISTA';
    case MEDICO = 'MEDICO';
    case RESIDENTE = 'RESIDENTE';
    case ACADEMICO = 'ACADEMICO';
}
