<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use stdClass;

/** Formulario configurable (`cms.bloque_formulario`): coloca en la página un formulario del sitio. */
final class SubtipoFormulario extends SubtipoBase
{
    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_formulario';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return ['contenido.formulario_uuid' => ['required', 'uuid']];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        return ['formulario_id' => $referencias->porUuid('cms.formulario', $contenido['formulario_uuid'], 'formulario_uuid')];
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        return ['formulario_uuid' => $referencias->uuidDe('cms.formulario', (int) $fila->formulario_id)];
    }
}
