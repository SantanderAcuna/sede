<?php

declare(strict_types=1);

namespace App\DTOs\Cms;

/** Lo que pide quien coloca un bloque nuevo en una versión. */
final readonly class EntradaDeBloque
{
    /**
     * @param  string  $tipo  Código del tipo de bloque (`texto_rico`, `imagen`, `galeria`…).
     * @param  string  $region  Código de la región donde se coloca (`principal`, `lateral`…).
     * @param  int|null  $orden  Posición en la región; `null` lo deja al final.
     * @param  string|null  $claseCss  Clases de apariencia; solo letras, números, espacios, guiones y guiones bajos.
     * @param  string|null  $ancla  Identificador para enlazar al bloque desde la misma página.
     * @param  array<string, mixed>  $contenido  Contenido propio del tipo; vacío en los que no lo tienen.
     */
    public function __construct(
        public string $tipo,
        public string $region,
        public ?int $orden,
        public bool $visible,
        public ?string $claseCss,
        public ?string $ancla,
        public array $contenido,
    ) {}
}
