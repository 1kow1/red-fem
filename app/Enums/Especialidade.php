<?php

namespace App\Enums;

/**
 * Equivalente a org.redefem.anamnese.enums.Especialidade.
 */
enum Especialidade: string
{
    case GINECOLOGIA = 'GINECOLOGIA';
    case ONCOLOGIA = 'ONCOLOGIA';
    case ODONTOLOGIA = 'ODONTOLOGIA';
    case NENHUMA = 'NENHUMA';
}
