<?php

declare(strict_types=1);

namespace App\Support\Cms;

use App\Enums\OrdenDeMedios;

/**
 * Lo que pide quien lista la mediateca de un sitio: qué buscar, de qué tipo y en qué orden.
 *
 * Agrupa los criterios para que el repositorio y el servicio no crezcan un parámetro cada vez que la lista aprende algo nuevo.
 */
final readonly class FiltrosDeMedios
{
    /**
     * @param  string|null  $texto  Busca en el nombre y en el texto alternativo; `null` o vacío no filtra.
     * @param  string|null  $tipo  Código del tipo de medio (`imagen`, `documento`…); `null` no filtra.
     * @param  OrdenDeMedios  $orden  Cómo se ordena la página; por omisión, los más recientes primero.
     * @param  bool  $retirados  `false` (por omisión) lista los activos; `true`, solo los retirados.
     */
    public function __construct(
        public ?string $texto = null,
        public ?string $tipo = null,
        public OrdenDeMedios $orden = OrdenDeMedios::RECIENTES,
        public bool $retirados = false,
    ) {}
}
