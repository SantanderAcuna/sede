<?php

declare(strict_types=1);

namespace App\DTOs\Cms;

/**
 * Lo que el panel envía para crear o editar la ruta de una página.
 *
 * @param  string  $idiomaCodigo  Código del idioma activo (`es-CO`).
 * @param  string  $slug  Texto de la ruta: minúsculas, números y guiones.
 * @param  bool  $esCanonica  Verdadero la marca como la dirección principal de la página en ese idioma.
 */
final readonly class EntradaDeRuta
{
    public function __construct(
        public string $idiomaCodigo,
        public string $slug,
        public bool $esCanonica,
    ) {}
}
