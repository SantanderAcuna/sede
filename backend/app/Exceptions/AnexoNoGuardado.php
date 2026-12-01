<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * El disco privado no pudo escribir un adjunto. Detiene la radicación para que la transacción se
 * deshaga: una solicitud que dice tener un anexo que no existe sería peor que un error.
 * El mensaje lleva el id de la solicitud y nada de lo que escribió la persona.
 */
final class AnexoNoGuardado extends RuntimeException
{
    public static function delArchivo(string $uuidSolicitud): self
    {
        return new self("No se pudo guardar un adjunto de la solicitud {$uuidSolicitud}.");
    }
}
