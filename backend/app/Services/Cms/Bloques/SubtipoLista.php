<?php

declare(strict_types=1);

namespace App\Services\Cms\Bloques;

use stdClass;

/**
 * Listado dinámico de contenidos (`cms.bloque_lista`): páginas de un tipo o noticias de una categoría, con un límite y
 * un orden, y un enlace «ver más» opcional a otra página.
 */
final class SubtipoLista extends SubtipoBase
{
    private const ORDENES = ['publicada_en_desc', 'publicada_en_asc', 'orden', 'titulo'];

    /**
     * {@inheritDoc}
     */
    public function tabla(): string
    {
        return 'cms.bloque_lista';
    }

    /**
     * {@inheritDoc}
     */
    public function reglas(): array
    {
        return [
            'contenido.titulo' => ['sometimes', 'nullable', 'string', 'max:200'],
            'contenido.tipo_pagina' => ['sometimes', 'nullable', 'string', 'max:40'],
            'contenido.categoria_noticia' => ['sometimes', 'nullable', 'string', 'max:40'],
            'contenido.limite' => ['sometimes', 'integer', 'between:1,50'],
            'contenido.orden' => ['sometimes', 'in:'.implode(',', self::ORDENES)],
            'contenido.pagina_ver_mas_uuid' => ['sometimes', 'nullable', 'uuid'],
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function fila(array $contenido, ResolvedorDeReferencias $referencias): array
    {
        return [
            'titulo' => $this->texto($contenido, 'titulo'),
            'tipo_pagina_filtro_id' => $referencias->porCodigoONulo('cms.tipo_pagina', $this->texto($contenido, 'tipo_pagina'), 'tipo_pagina'),
            'categoria_noticia_id' => $referencias->porCodigoONulo('cms.categoria_noticia', $this->texto($contenido, 'categoria_noticia'), 'categoria_noticia'),
            'limite' => $this->entero($contenido, 'limite', 6),
            'orden' => $this->texto($contenido, 'orden') ?? 'publicada_en_desc',
            'pagina_ver_mas_id' => $referencias->porUuidONulo('cms.pagina', $this->texto($contenido, 'pagina_ver_mas_uuid'), 'pagina_ver_mas_uuid'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function contenido(stdClass $fila, array $hijos, ResolvedorDeReferencias $referencias): array
    {
        return [
            'titulo' => $fila->titulo,
            'tipo_pagina' => $referencias->codigoDe('cms.tipo_pagina', $fila->tipo_pagina_filtro_id === null ? null : (int) $fila->tipo_pagina_filtro_id),
            'categoria_noticia' => $referencias->codigoDe('cms.categoria_noticia', $fila->categoria_noticia_id === null ? null : (int) $fila->categoria_noticia_id),
            'limite' => (int) $fila->limite,
            'orden' => $fila->orden,
            'pagina_ver_mas_uuid' => $referencias->uuidDe('cms.pagina', $fila->pagina_ver_mas_id === null ? null : (int) $fila->pagina_ver_mas_id),
        ];
    }
}
