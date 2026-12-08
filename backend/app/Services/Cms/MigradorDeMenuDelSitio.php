<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\MenuRepositoryInterface;
use App\Models\Cms\Menu as MenuCms;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Sitio;
use App\Models\Menu;
use Illuminate\Support\Facades\DB;

/**
 * Copia el menú del sitio de `public.menus` a `cms.menu` y `cms.menu_item` (F7.7), y comprueba que quedó igual.
 *
 * No toca la tabla de origen: esa es la copia previa y queda intacta. Se crea un menú por ubicación y solo si el sitio no
 * tiene ya uno con esa clave, así que repetir la migración no pisa lo que una persona editora haya cambiado en el CMS.
 * Un ítem agrupador (sin ruta) pasa con `#` como destino. Los ítems con roles asignados no se copian y se reportan,
 * porque el CMS no tiene ese concepto para el sitio público.
 */
final class MigradorDeMenuDelSitio
{
    private const PROFUNDIDAD_MINIMA = 3;

    public function __construct(
        private readonly MenuRepositoryInterface $menuAnterior,
        private readonly MenuPublicoDelSitio $menuNuevo,
    ) {}

    /**
     * Copia cada ubicación del menú del sitio que todavía no esté en el CMS.
     *
     * @return array{creados: list<string>, existentes: list<string>, items: int, omitidos: list<string>}
     *                                                                                                    Menús creados, menús que ya estaban, ítems copiados y ítems omitidos con su motivo.
     */
    public function migrar(Sitio $sitio): array
    {
        $informe = ['creados' => [], 'existentes' => [], 'items' => 0, 'omitidos' => []];

        foreach ($this->ubicacionesConMenu() as $ubicacion) {
            if (MenuCms::query()->where('sitio_id', $sitio->id)->where('clave', $ubicacion)->exists()) {
                $informe['existentes'][] = $ubicacion;

                continue;
            }
            DB::transaction(function () use ($sitio, $ubicacion, &$informe): void {
                $copiados = $this->copiarUbicacion($sitio, $ubicacion, $informe['omitidos']);
                $informe['creados'][] = $ubicacion;
                $informe['items'] += $copiados;
            });
        }

        return $informe;
    }

    /**
     * Diferencias entre lo que lee el sitio hoy del menú anterior y lo que leería del CMS, por ubicación.
     *
     * @return list<string> Vacía si son equivalentes: mismas ubicaciones, mismos ítems, mismo texto, ruta y orden.
     */
    public function diferencias(): array
    {
        $diferencias = [];
        foreach ($this->ubicacionesConMenu() as $ubicacion) {
            $anterior = $this->canonico($this->arbolAnterior($ubicacion));
            $nuevo = $this->canonico($this->menuNuevo->arbol($ubicacion));
            if ($anterior !== $nuevo) {
                $diferencias[] = "Ubicación «{$ubicacion}»: el menú del CMS no coincide con el anterior.";
            }
        }

        return $diferencias;
    }

    /** @return list<string> */
    private function ubicacionesConMenu(): array
    {
        /** @var list<string> $codigos */
        $codigos = DB::table('menus as m')
            ->join('menu_ubicaciones as u', 'u.id', '=', 'm.ubicacion_id')
            ->where('m.ambito', 'sitio')->where('m.activo', true)->whereNull('m.retirado_en')
            ->groupBy('u.codigo', 'u.orden')->orderBy('u.orden')->pluck('u.codigo')->all();

        return $codigos;
    }

    /**
     * @param  list<string>  $omitidos
     */
    private function copiarUbicacion(Sitio $sitio, string $ubicacion, array &$omitidos): int
    {
        $raices = $this->arbolAnterior($ubicacion);
        $nivelMaximo = $this->nivelMaximo($raices, 1);
        $menu = MenuCms::create([
            'sitio_id' => $sitio->id,
            'ubicacion_menu_id' => (int) DB::table('cms.ubicacion_menu')->where('codigo', $ubicacion)->value('id'),
            'clave' => $ubicacion,
            'nombre' => (string) DB::table('cms.ubicacion_menu')->where('codigo', $ubicacion)->value('nombre'),
            'maxima_profundidad' => max(self::PROFUNDIDAD_MINIMA, $nivelMaximo),
            'es_visible' => true,
            'fecha_publicacion' => now(),
        ]);

        return $this->copiarNivel($menu, $raices, null, $omitidos);
    }

    /**
     * @param  iterable<Menu>  $hermanos
     * @param  list<string>  $omitidos
     */
    private function copiarNivel(MenuCms $menu, iterable $hermanos, ?int $padreId, array &$omitidos): int
    {
        $copiados = 0;
        $orden = 0;
        foreach ($hermanos as $anterior) {
            if ($anterior->rolesAsignados()->exists()) {
                $omitidos[] = "«{$anterior->etiqueta}» ({$anterior->slug}): tiene roles asignados";

                continue;
            }
            $item = MenuItem::create([
                'menu_id' => $menu->id,
                'menu_item_padre_id' => $padreId,
                'etiqueta' => $anterior->etiqueta,
                'url_externa' => $anterior->ruta === null || $anterior->ruta === '' ? MenuCmsService::DESTINO_AGRUPADOR : $anterior->ruta,
                'orden' => ++$orden,
                'fecha_publicacion' => now(),
            ]);
            $copiados += 1 + $this->copiarNivel($menu, $anterior->relationLoaded('hijos') ? $anterior->hijos : [], $item->id, $omitidos);
        }

        return $copiados;
    }

    /** @param  iterable<Menu>  $nodos */
    private function nivelMaximo(iterable $nodos, int $nivel): int
    {
        $maximo = $nivel - 1;
        foreach ($nodos as $nodo) {
            $maximo = max($maximo, $nivel, $this->nivelMaximo($nodo->relationLoaded('hijos') ? $nodo->hijos : [], $nivel + 1));
        }

        return $maximo;
    }

    /**
     * El árbol anterior tal como lo lee el sitio: hasta tres niveles, solo ítems activos y no retirados.
     *
     * @return iterable<Menu>
     */
    private function arbolAnterior(string $ubicacion): iterable
    {
        return $this->menuAnterior->getVisibleTree(null, $ubicacion);
    }

    /**
     * Lo que se compara de un árbol: texto, ruta y orden relativo de cada ítem, sin ids ni textos de apoyo.
     *
     * @param  iterable<Menu|array<string, mixed>>  $nodos
     * @return list<array{etiqueta: string, ruta: string|null, hijos: list<mixed>}>
     */
    private function canonico(iterable $nodos): array
    {
        $lista = [];
        foreach ($nodos as $nodo) {
            $esArreglo = is_array($nodo);
            $hijos = $esArreglo ? ($nodo['hijos'] ?? []) : ($nodo->relationLoaded('hijos') ? $nodo->hijos : []);
            $ruta = $esArreglo ? $nodo['ruta'] : $nodo->ruta;
            $lista[] = [
                'etiqueta' => (string) ($esArreglo ? $nodo['etiqueta'] : $nodo->etiqueta),
                'ruta' => $ruta === '' ? null : $ruta,
                'hijos' => $this->canonico($hijos),
            ];
        }

        return $lista;
    }
}
