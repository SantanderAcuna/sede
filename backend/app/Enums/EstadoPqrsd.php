<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * El estado de una solicitud ciudadana a lo largo de su vida. Toda radicación nace `radicada`;
 * cada cambio de estado deja una fila en `pqrsd.evento`, que es lo que lee el seguimiento público.
 */
enum EstadoPqrsd: string
{
    case RADICADA = 'radicada';
    case EN_TRAMITE = 'en_tramite';
    case RESPONDIDA = 'respondida';
    case CERRADA = 'cerrada';
}
