<?php

declare(strict_types=1);

namespace App\Exceptions\Cms;

use RuntimeException;

/**
 * Se intentó editar una versión que ya salió del borrador.
 *
 * Una versión en revisión, aprobada o publicada es la que alguien leyó y aprobó: cambiarla sin pasar otra vez por el
 * flujo anularía esa aprobación. Quien edita crea una versión nueva. El controlador responde 409.
 */
final class VersionNoEditable extends RuntimeException
{
    public function __construct(public readonly string $estado)
    {
        parent::__construct("La versión está en estado «{$estado}» y solo se edita en borrador. Crea una versión nueva.");
    }
}
