<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * La imagen pasó la validación de tipo, pero GD no puede convertirla en píxeles (un WebP animado, un
 * archivo dañado). Sin píxeles no se puede adaptar ni limpiar, así que no se guarda.
 */
final class ImagenNoDecodificable extends RuntimeException
{
    /** Lo que se le dice a quien la subió: qué pasó y qué subir en su lugar. */
    public const MENSAJE = 'No se pudo leer la imagen. Si es animada o está dañada, súbala como foto fija en PNG, JPG o WebP.';

    public function __construct()
    {
        parent::__construct(self::MENSAJE);
    }
}
