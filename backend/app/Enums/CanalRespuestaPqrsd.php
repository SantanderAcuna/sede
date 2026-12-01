<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Canal por el que la Entidad debe notificar la respuesta (RF-B1-031; Ley 1437/2011, arts. 56, 67
 * y 69). Sólo `correo` exige una dirección de correo en la petición.
 */
enum CanalRespuestaPqrsd: string
{
    case CORREO = 'correo';
    case SMS = 'sms';
    case CERTIFICADO = 'certificado';
    case AVISO = 'aviso';
    case FISICO = 'fisico';
}
