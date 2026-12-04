<?php

declare(strict_types=1);

namespace App\Support\Transparencia;

use App\Models\Menu;

/**
 * Las diez subsecciones de Ley 1712, en el orden de la matriz ITA.
 *
 * El contrato las identifica por `codigo` (enum cerrado) y por `numero_ley` (1-10). El menú
 * administrado guarda el título y el orden; este catálogo traduce ese orden al código del
 * contrato y evita que el nombre visible dependa del número que traiga la etiqueta.
 */
final class Subsecciones
{
    /** @var array<int, string> */
    public const CODIGOS = [
        1 => 'informacion-entidad',
        2 => 'normativa',
        3 => 'contratacion',
        4 => 'planeacion',
        5 => 'tramites',
        6 => 'participa',
        7 => 'datos-abiertos',
        8 => 'grupos-interes',
        9 => 'reporte-especifico',
        10 => 'tributaria',
    ];

    /** @var array<int, string> */
    public const NOMBRES = [
        1 => 'Información de la Entidad',
        2 => 'Normativa',
        3 => 'Contratación',
        4 => 'Planeación, Presupuesto e Informes',
        5 => 'Trámites',
        6 => 'Participa',
        7 => 'Datos Abiertos',
        8 => 'Información específica para grupos de interés',
        9 => 'Obligación de reporte de información',
        10 => 'Información Tributaria en Entidades Territoriales Locales',
    ];

    /**
     * La subsección que corresponde a una fila del menú lateral.
     *
     * @return array<string, mixed>|null
     */
    public static function desdeMenu(Menu $menu): ?array
    {
        $orden = (int) $menu->orden;
        if (! isset(self::CODIGOS[$orden])) {
            return null;
        }

        $nombre = trim((string) preg_replace('/^\d+\.\s*/', '', $menu->etiqueta));

        return self::item(
            $menu->id,
            $orden,
            $nombre === '' ? self::NOMBRES[$orden] : $nombre,
            $menu->descripcion,
            '/transparencia/'.$menu->slug,
        );
    }

    /**
     * La subsección del contrato a partir de su código.
     *
     * @return array<string, mixed>|null
     */
    public static function porCodigo(string $codigo): ?array
    {
        $orden = array_search($codigo, self::CODIGOS, true);
        if ($orden === false) {
            return null;
        }

        $orden = (int) $orden;

        return self::item($orden, $orden, self::NOMBRES[$orden], null, null);
    }

    /**
     * La subsección a la que pertenece un resultado de la búsqueda.
     *
     * Solo los trámites están indexados dentro de una subsección de transparencia. Las políticas
     * son documentos legales del pie y no pertenecen a una de las diez secciones: viajan sin
     * subsección en vez de asignarles una que no les corresponde.
     *
     * @return array<string, mixed>|null
     */
    public static function porTipo(string $tipo): ?array
    {
        $orden = match ($tipo) {
            'tramite' => 5,
            default => null,
        };

        if ($orden === null) {
            return null;
        }

        return self::item($orden, $orden, self::NOMBRES[$orden], null, null);
    }

    /**
     * @return array<string, mixed>
     */
    private static function item(
        int $id,
        int $orden,
        string $nombre,
        ?string $descripcion,
        ?string $url,
    ): array {
        return [
            'id' => $id,
            'type' => 'subseccion-transparencia',
            'codigo' => self::CODIGOS[$orden],
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'orden' => $orden,
            'numero_ley' => $orden,
            'url' => $url,
        ];
    }
}
