<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * El tipo de una solicitud ciudadana. Los valores son los del formulario del sitio y los del
 * CHECK de `pqrsd.solicitud.tipo`: lo que viaja en `tipo_solicitud` es lo que se guarda.
 */
enum TipoPqrsd: string
{
    case PETICION = 'peticion';
    case QUEJA = 'queja';
    case RECLAMO = 'reclamo';
    case SOLICITUD_INFORMACION = 'solicitud_informacion';
    case SUGERENCIA = 'sugerencia';
    case DENUNCIA = 'denuncia';
    case FELICITACION = 'felicitacion';

    /** Nombre legible, para el correo del acuse de recibo. */
    public function etiqueta(): string
    {
        return match ($this) {
            self::PETICION => 'petición',
            self::QUEJA => 'queja',
            self::RECLAMO => 'reclamo',
            self::SOLICITUD_INFORMACION => 'solicitud de información',
            self::SUGERENCIA => 'sugerencia',
            self::DENUNCIA => 'denuncia',
            self::FELICITACION => 'felicitación',
        };
    }
}
