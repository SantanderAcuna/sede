<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\LecturaPublicaRepositoryInterface;
use App\Models\Cms\Idioma;
use Illuminate\Support\Str;
use stdClass;

/**
 * El menú público del sitio principal leído del CMS, con la forma que ya devolvía `/identidad/menu`.
 *
 * Solo trae lo publicado (menú y ítem visibles, no retirados, dentro de su vigencia, y con su página publicada si
 * apuntan a una). Un ítem que solo agrupa (destino `#`) sale sin ruta, como salían los del menú anterior.
 */
final class MenuPublicoDelSitio
{
    private const SITIO_PRINCIPAL = 'principal';

    public function __construct(private readonly LecturaPublicaRepositoryInterface $repositorio) {}

    /**
     * El árbol del menú de esa ubicación.
     *
     * @param  string  $ubicacion  Código de la ubicación (`principal`, `lateral`, `mapa_sitio`…).
     * @return list<array<string, mixed>> Vacío si el sitio no existe o la ubicación no tiene menú publicado.
     */
    public function arbol(string $ubicacion): array
    {
        $sitio = $this->repositorio->sitio(self::SITIO_PRINCIPAL);
        if ($sitio === null) {
            return [];
        }

        $filas = $this->repositorio->menu((int) $sitio->sitio_id, $ubicacion, Idioma::CODIGO_POR_OMISION);
        $hijosPorPadre = [];
        foreach ($filas as $fila) {
            $hijosPorPadre[(int) ($fila->menu_item_padre_id ?? 0)][] = $fila;
        }
        $existentes = array_flip(array_map(static fn (stdClass $fila): int => (int) $fila->menu_item_id, $filas));

        $raices = [];
        foreach ($filas as $fila) {
            if ($fila->menu_item_padre_id === null || ! isset($existentes[(int) $fila->menu_item_padre_id])) {
                $raices[] = $this->nodo($fila, $hijosPorPadre, $ubicacion);
            }
        }

        return $raices;
    }

    /**
     * @param  array<int, list<stdClass>>  $hijosPorPadre
     * @return array<string, mixed>
     */
    private function nodo(stdClass $fila, array $hijosPorPadre, string $ubicacion): array
    {
        $hijos = [];
        foreach ($hijosPorPadre[(int) $fila->menu_item_id] ?? [] as $hijo) {
            $hijos[] = $this->nodo($hijo, $hijosPorPadre, $ubicacion);
        }

        return [
            'id' => (int) $fila->menu_item_id,
            'type' => 'menu-item',
            'slug' => Str::slug((string) $fila->etiqueta),
            'etiqueta' => (string) $fila->etiqueta,
            'ruta' => $this->ruta($fila),
            'descripcion' => null,
            'orden' => (int) $fila->orden,
            'visible' => true,
            'activo' => true,
            'ambito' => 'sitio',
            'ubicacion' => $ubicacion,
            'tipo' => 'interno',
            'hijos' => $hijos,
        ];
    }

    /** La ruta de un ítem: la de su página, la dirección que tenga, o `null` si solo agrupa. */
    private function ruta(stdClass $fila): ?string
    {
        if ($fila->slug !== null && $fila->slug !== '') {
            return '/'.ltrim((string) $fila->slug, '/');
        }
        $url = (string) ($fila->url_externa ?? '');

        return $url === '' || $url === MenuCmsService::DESTINO_AGRUPADOR ? null : $url;
    }
}
