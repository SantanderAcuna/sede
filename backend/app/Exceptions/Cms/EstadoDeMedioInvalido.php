<?php

declare(strict_types=1);

namespace App\Exceptions\Cms;

use RuntimeException;

/**
 * Se pidió retirar un medio que ya está retirado, o reactivar uno que está activo.
 *
 * El controlador la traduce a 409: la petición es correcta, pero el estado actual del medio no la admite.
 */
final class EstadoDeMedioInvalido extends RuntimeException
{
    public static function yaRetirado(): self
    {
        return new self('El medio ya está retirado.');
    }

    public static function noRetirado(): self
    {
        return new self('El medio no está retirado.');
    }
}
