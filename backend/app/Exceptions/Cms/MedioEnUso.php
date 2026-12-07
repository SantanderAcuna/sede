<?php

declare(strict_types=1);

namespace App\Exceptions\Cms;

use RuntimeException;

/**
 * Se intentó eliminar un medio que una página, un bloque, una noticia o el tema del sitio todavía usan.
 *
 * Las claves foráneas `RESTRICT` de la base lo impiden; esta es la forma de dominio, para que el controlador responda 409 y
 * diga dónde se usa, no un 500.
 */
final class MedioEnUso extends RuntimeException
{
    /**
     * @param  int  $usos  Cantidad de lugares donde se usa.
     */
    public function __construct(public readonly int $usos)
    {
        parent::__construct("El medio se usa en {$usos} lugar(es) y no se puede eliminar. Quítalo de ellos primero.");
    }
}
