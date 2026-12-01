<?php

declare(strict_types=1);

namespace App\Enums;

/** Documentos de identidad que el formulario ofrece; los valores son los del CHECK de la tabla. */
enum TipoDocumentoPqrsd: string
{
    case CEDULA_CIUDADANIA = 'cedula_ciudadania';
    case CEDULA_EXTRANJERIA = 'cedula_extranjeria';
    case NIT = 'nit';
    case PASAPORTE = 'pasaporte';
    case TARJETA_IDENTIDAD = 'tarjeta_identidad';
}
