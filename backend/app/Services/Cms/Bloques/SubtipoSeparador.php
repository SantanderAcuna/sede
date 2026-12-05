<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use stdClass;

/** Separador visual: no tiene contenido propio ni tabla, solo ocupa su lugar en la región. */
final class SubtipoSeparador extends SubtipoBase
{
    /**
     * {@inheritDoc}
     */
    public function tabla(): ?string
    {
        return null;
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        return [];
    }
}
