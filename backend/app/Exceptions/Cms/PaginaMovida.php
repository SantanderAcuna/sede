<?php

declare(strict_types=1);

namespace App\Exceptions\Cms;

use RuntimeException;

/**
 * La dirección pedida es una ruta anterior de una página que hoy se publica con otra.
 *
 * El sitio conserva las rutas viejas para no romper enlaces: quien llega por una de ellas es redirigido a la canónica
 * (301). El controlador lo traduce a esa respuesta.
 */
final class PaginaMovida extends RuntimeException
{
    public function __construct(public readonly string $slugCanonico)
    {
        parent::__construct("La página ahora se publica en «{$slugCanonico}».");
    }
}
