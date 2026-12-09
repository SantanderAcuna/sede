<?php

declare(strict_types=1);

namespace App\Exceptions\Cms;

use RuntimeException;

/**
 * La dirección pedida fue pública y ya no lo es: la versión se retiró o la página se desactivó.
 *
 * El controlador la traduce a 410, que es lo que permite al sitio descartar su copia de respaldo sin confundirlo con un 404.
 */
final class PaginaRetirada extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('La página ya no está publicada.');
    }
}
