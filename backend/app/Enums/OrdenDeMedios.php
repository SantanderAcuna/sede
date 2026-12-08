<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Cómo se ordena la lista de la mediateca del panel.
 *
 * Es la lista cerrada que acepta el parámetro `orden` de `GET /panel/cms/sitios/{sitio}/medios`: un valor que no esté aquí se rechaza
 * con 422 en vez de ordenar por cualquier columna que llegue en la petición. Todos los órdenes desempatan por `id`, para que la
 * paginación no repita ni se salte filas cuando varios medios comparten fecha o nombre.
 */
enum OrdenDeMedios: string
{
    case RECIENTES = 'recientes';
    case ANTIGUOS = 'antiguos';
    case NOMBRE = 'nombre';
    case NOMBRE_DESCENDENTE = 'nombre_desc';

    /** El orden con el que la lista siempre se ha mostrado: lo último que se subió, primero. */
    public static function porDefecto(): self
    {
        return self::RECIENTES;
    }
}
