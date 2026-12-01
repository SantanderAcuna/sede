<?php

declare(strict_types=1);

namespace App\Enums;

/** Persona natural (nombres y apellidos) o jurídica (razón social). */
enum TipoPersonaPqrsd: string
{
    case NATURAL = 'natural';
    case JURIDICA = 'juridica';
}
