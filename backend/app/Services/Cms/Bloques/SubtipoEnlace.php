<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * Enlace o botón de acción (`cms.bloque_enlace`).
 *
 * Apunta a una página del sitio o a una dirección; la dirección solo puede ser http, https, mailto, tel o una ruta del
 * sitio. Un enlace que abre otra pestaña lleva siempre `noopener noreferrer`.
 */
final class SubtipoEnlace extends SubtipoBase
{
    private const REL_DE_PESTANA_NUEVA = 'noopener noreferrer';

    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_enlace';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [
            'contenido.tipo_enlace' => ['required', 'string', 'max:40'],
            'contenido.etiqueta' => ['required', 'string', 'max:200'],
            'contenido.url' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'contenido.pagina_destino_uuid' => ['sometimes', 'nullable', 'uuid'],
            'contenido.target' => ['sometimes', 'in:_self,_blank'],
            'contenido.descripcion' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        $url = $this->texto($contenido, 'url');
        $pagina = $this->texto($contenido, 'pagina_destino_uuid');
        if ($url === null && $pagina === null) {
            throw ValidationException::withMessages(['contenido.url' => ['Indica una dirección o una página de destino.']]);
        }
        $this->exigirDestinoSeguro($url, 'url');
        $target = $this->texto($contenido, 'target') ?? '_self';

        return [
            'tipo_enlace_id' => $referencias->porCodigo('cms.tipo_enlace', $contenido['tipo_enlace'], 'tipo_enlace'),
            'pagina_destino_id' => $referencias->porUuidONulo('cms.pagina', $pagina, 'pagina_destino_uuid'),
            'etiqueta' => (string) $contenido['etiqueta'],
            'url' => $url,
            'target' => $target,
            'rel' => $target === '_blank' ? self::REL_DE_PESTANA_NUEVA : null,
            'descripcion' => $this->texto($contenido, 'descripcion'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        return [
            'tipo_enlace' => $referencias->codigoDe('cms.tipo_enlace', (int) $fila->tipo_enlace_id),
            'etiqueta' => $fila->etiqueta,
            'url' => $fila->url,
            'pagina_destino_uuid' => $referencias->uuidDe('cms.pagina', $fila->pagina_destino_id === null ? null : (int) $fila->pagina_destino_id),
            'target' => $fila->target,
            'rel' => $fila->rel,
            'descripcion' => $fila->descripcion,
        ];
    }
}
