<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Imagen con texto alternativo (`cms.bloque_medio`); la usan los tipos `imagen` y `hero`.
 *
 * Regla de accesibilidad: toda imagen lleva texto alternativo, salvo que se marque como decorativa, y entonces no puede
 * llevarlo (la base de datos lo garantiza también).
 */
final class SubtipoMedio extends SubtipoBase
{
    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_medio';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [
            'contenido.medio_uuid' => ['required', 'uuid'],
            'contenido.es_decorativo' => ['sometimes', 'boolean'],
            'contenido.alt' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'contenido.pie' => ['sometimes', 'nullable', 'string', 'max:300'],
            'contenido.enlace_url' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'contenido.permite_control_reproduccion' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        $decorativo = $this->booleano($contenido, 'es_decorativo', false);
        $alt = $this->texto($contenido, 'alt');
        if (! $decorativo && $alt === null) {
            throw ValidationException::withMessages(['contenido.alt' => ['Describe la imagen o márcala como decorativa.']]);
        }
        $enlace = $this->texto($contenido, 'enlace_url');
        $this->exigirDestinoSeguro($enlace, 'enlace_url');

        return [
            'medio_id' => $referencias->porUuid('cms.medio', $contenido['medio_uuid'], 'medio_uuid'),
            'alt' => $decorativo ? '' : (string) $alt,
            'pie' => $this->texto($contenido, 'pie'),
            'es_decorativo' => $decorativo,
            'enlace_url' => $enlace,
            'permite_control_reproduccion' => $this->booleano($contenido, 'permite_control_reproduccion', true),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        return [
            'medio_uuid' => $referencias->uuidDe('cms.medio', (int) $fila->medio_id),
            'alt' => $fila->alt,
            'es_decorativo' => (bool) $fila->es_decorativo,
            'pie' => $fila->pie,
            'enlace_url' => $fila->enlace_url,
            'permite_control_reproduccion' => (bool) $fila->permite_control_reproduccion,
        ];
    }
}
