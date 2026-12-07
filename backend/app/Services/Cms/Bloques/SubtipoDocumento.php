<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use stdClass;

/**
 * Documento descargable (`cms.bloque_documento`): apunta a un documento de transparencia (`doc.documento`) y le pone
 * etiqueta, formato y peso para quien lo descarga.
 */
final class SubtipoDocumento extends SubtipoBase
{
    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_documento';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [
            'contenido.documento_uuid' => ['required', 'uuid'],
            'contenido.etiqueta' => ['required', 'string', 'max:250'],
            'contenido.formato' => ['sometimes', 'nullable', 'string', 'max:20'],
            'contenido.peso_bytes' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'contenido.es_accesible' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        return [
            'documento_id' => $referencias->porUuid('doc.documento', $contenido['documento_uuid'], 'documento_uuid'),
            'etiqueta' => (string) $contenido['etiqueta'],
            'formato' => $this->texto($contenido, 'formato'),
            'peso_bytes' => $contenido['peso_bytes'] ?? null,
            'es_accesible' => $this->booleano($contenido, 'es_accesible', true),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        return [
            'documento_uuid' => $referencias->uuidDe('doc.documento', (int) $fila->documento_id),
            'etiqueta' => $fila->etiqueta,
            'formato' => $fila->formato,
            'peso_bytes' => $fila->peso_bytes === null ? null : (int) $fila->peso_bytes,
            'es_accesible' => (bool) $fila->es_accesible,
        ];
    }
}
