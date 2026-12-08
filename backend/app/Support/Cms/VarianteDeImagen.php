<?php

declare(strict_types=1);

namespace App\Support\Cms;

/**
 * Una variante responsiva de una imagen de la mediateca, ya generada y todavía sin guardar.
 *
 * @param  string  $sufijo  Cómo se nombra y se pide: el ancho con una `w` (`320w`), como en `srcset`.
 * @param  int  $ancho  Ancho de la variante en píxeles.
 * @param  int  $alto  Alto de la variante en píxeles; conserva la proporción del original.
 * @param  string  $formato  Formato del archivo (`webp`).
 * @param  string  $contenido  Los bytes de la imagen.
 */
final readonly class VarianteDeImagen
{
    public function __construct(
        public string $sufijo,
        public int $ancho,
        public int $alto,
        public string $formato,
        public string $contenido,
    ) {}

    /** Tamaño en bytes del archivo. */
    public function bytes(): int
    {
        return strlen($this->contenido);
    }

    /** El tipo MIME que corresponde al formato. */
    public function mime(): string
    {
        return 'image/'.$this->formato;
    }
}
