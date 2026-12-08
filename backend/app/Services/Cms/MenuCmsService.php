<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\MenuCmsRepositoryInterface;
use App\Contracts\Services\Cms\MenuCmsServiceInterface;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Sitio;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Menús de un sitio y sus ítems anidados.
 *
 * Un ítem apunta a una página del CMS o a una dirección. Un ítem que solo agrupa a otros (un encabezado de columna) usa
 * como dirección la marca `#`: la base de datos exige un destino y el sitio la lee como «sin enlace».
 */
final class MenuCmsService implements MenuCmsServiceInterface
{
    /** Dirección que marca un ítem agrupador, sin enlace propio. */
    public const DESTINO_AGRUPADOR = '#';

    private const MOTIVO_DE_RETIRO = 'Retirado desde el panel.';

    private const CAMPOS_MENU = ['clave', 'nombre', 'descripcion', 'maxima_profundidad', 'es_visible', 'orden'];

    private const CAMPOS_ITEM = ['etiqueta', 'url_externa', 'orden', 'icono', 'target', 'rel', 'es_visible', 'vigente_desde', 'vigente_hasta'];

    public function __construct(private readonly MenuCmsRepositoryInterface $repositorio) {}

    /**
     * {@inheritDoc}
     */
    public function listar(Sitio $sitio): Collection
    {
        return $this->repositorio->deSitio($sitio);
    }

    public function detalle(Menu $menu): Menu
    {
        return $this->repositorio->conItems($menu);
    }

    /**
     * {@inheritDoc}
     */
    public function crear(Sitio $sitio, array $campos, User $usuario): Menu
    {
        $ubicacionId = $this->repositorio->ubicacionId((string) ($campos['ubicacion'] ?? ''));
        if ($ubicacionId === null) {
            throw ValidationException::withMessages(['ubicacion' => ['La ubicación del menú no existe.']]);
        }
        $this->validarClave($sitio->id, (string) $campos['clave'], null);
        $esVisible = (bool) ($campos['es_visible'] ?? true);

        return $this->repositorio->crearMenu([
            'sitio_id' => $sitio->id,
            'ubicacion_menu_id' => $ubicacionId,
            'fecha_publicacion' => $esVisible ? now() : null,
            'created_by' => $usuario->id,
            'updated_by' => $usuario->id,
        ] + array_intersect_key($campos, array_flip(self::CAMPOS_MENU)));
    }

    /**
     * {@inheritDoc}
     */
    public function actualizar(Menu $menu, array $campos, User $usuario): Menu
    {
        if (isset($campos['clave'])) {
            $this->validarClave($menu->sitio_id, (string) $campos['clave'], $menu->id);
        }
        if (isset($campos['maxima_profundidad'])) {
            $this->validarProfundidadMaxima($menu, (int) $campos['maxima_profundidad']);
        }
        $cambios = array_intersect_key($campos, array_flip(self::CAMPOS_MENU)) + ['updated_by' => $usuario->id];
        if (($cambios['es_visible'] ?? false) === true && $menu->fecha_publicacion === null) {
            $cambios['fecha_publicacion'] = now();
        }

        return $this->repositorio->actualizarMenu($menu, $cambios);
    }

    /**
     * {@inheritDoc}
     */
    public function agregarItem(Menu $menu, array $campos, User $usuario): MenuItem
    {
        $padreId = $this->resolverPadre($menu, $campos['padre_uuid'] ?? null);
        $this->validarNivel($menu, $padreId);
        $orden = isset($campos['orden']) ? (int) $campos['orden'] : $this->repositorio->siguienteOrden($menu->id, $padreId);
        $this->validarPosicion($menu->id, $padreId, $orden, null);

        return $this->repositorio->crearItem([
            'menu_id' => $menu->id,
            'menu_item_padre_id' => $padreId,
            'orden' => $orden,
            'fecha_publicacion' => now(),
            'created_by' => $usuario->id,
            'updated_by' => $usuario->id,
        ] + $this->destino($menu, $campos) + array_diff_key(array_intersect_key($campos, array_flip(self::CAMPOS_ITEM)), ['orden' => 0]));
    }

    /**
     * {@inheritDoc}
     */
    public function actualizarItem(MenuItem $item, array $campos, User $usuario): MenuItem
    {
        $menu = $item->menu;
        $cambios = array_intersect_key($campos, array_flip(self::CAMPOS_ITEM)) + ['updated_by' => $usuario->id];

        $padreId = $item->menu_item_padre_id;
        if (array_key_exists('padre_uuid', $campos)) {
            $padreId = $this->resolverPadre($menu, $campos['padre_uuid']);
            $this->validarMovimiento($menu, $item, $padreId);
            $cambios['menu_item_padre_id'] = $padreId;
        }
        $orden = isset($campos['orden']) ? (int) $campos['orden'] : $item->orden;
        if (array_key_exists('padre_uuid', $campos) || isset($campos['orden'])) {
            $this->validarPosicion($menu->id, $padreId, $orden, $item->id);
        }
        if (array_key_exists('pagina_uuid', $campos) || array_key_exists('url_externa', $campos)) {
            $cambios = $this->destino($menu, $campos + ['url_externa' => $item->url_externa]) + $cambios;
        }

        return $this->repositorio->actualizarItem($item, $cambios);
    }

    public function retirarItem(MenuItem $item, User $usuario): MenuItem
    {
        if ($item->retirado_en !== null) {
            throw ValidationException::withMessages(['item' => ['El ítem ya estaba retirado.']]);
        }
        if ($this->repositorio->tieneHijosActivos($item)) {
            throw ValidationException::withMessages(['item' => ['El ítem tiene hijos: muévalos o retírelos antes.']]);
        }

        return $this->repositorio->actualizarItem($item, [
            'retirado_en' => now(), 'motivo_retiro' => self::MOTIVO_DE_RETIRO, 'updated_by' => $usuario->id,
        ]);
    }

    /**
     * El destino del ítem: una página del sitio o una dirección, nunca las dos.
     *
     * @param  array<string, mixed>  $campos
     * @return array{pagina_id: int|null, url_externa: string|null}
     *
     * @throws ValidationException Si no hay destino o la página no es del sitio.
     */
    private function destino(Menu $menu, array $campos): array
    {
        $paginaUuid = $campos['pagina_uuid'] ?? null;
        if (is_string($paginaUuid) && $paginaUuid !== '') {
            $paginaId = $this->repositorio->paginaId($menu->sitio_id, $paginaUuid);
            if ($paginaId === null) {
                throw ValidationException::withMessages(['pagina_uuid' => ['La página no existe en este sitio.']]);
            }

            return ['pagina_id' => $paginaId, 'url_externa' => null];
        }
        $url = $campos['url_externa'] ?? null;
        if (! is_string($url) || $url === '') {
            throw ValidationException::withMessages(['url_externa' => ['Indique una página o una dirección de destino.']]);
        }

        return ['pagina_id' => null, 'url_externa' => $url];
    }

    private function resolverPadre(Menu $menu, mixed $padreUuid): ?int
    {
        if (! is_string($padreUuid) || $padreUuid === '') {
            return null;
        }
        $padreId = $this->repositorio->itemId($menu->id, $padreUuid);
        if ($padreId === null) {
            throw ValidationException::withMessages(['padre_uuid' => ['El ítem padre no pertenece a este menú.']]);
        }

        return $padreId;
    }

    private function validarNivel(Menu $menu, ?int $padreId): void
    {
        $nivel = $padreId === null ? 1 : $this->repositorio->nivelDe($padreId) + 1;
        if ($nivel > $menu->maxima_profundidad) {
            throw ValidationException::withMessages(['padre_uuid' => ["Este menú admite {$menu->maxima_profundidad} niveles."]]);
        }
    }

    /**
     * Mover un ítem no puede dejarlo dentro de sí mismo ni de uno de sus descendientes, ni sacar su rama de la profundidad.
     *
     * @throws ValidationException
     */
    private function validarMovimiento(Menu $menu, MenuItem $item, ?int $padreId): void
    {
        if ($padreId === null) {
            return;
        }
        if ($padreId === $item->id || in_array($padreId, $this->repositorio->descendientes($item->id), true)) {
            throw ValidationException::withMessages(['padre_uuid' => ['Un ítem no puede quedar dentro de sí mismo ni de sus descendientes.']]);
        }
        $this->validarNivel($menu, $padreId);
        $ramas = $this->alturaDeRama($item);
        if ($this->repositorio->nivelDe($padreId) + $ramas > $menu->maxima_profundidad) {
            throw ValidationException::withMessages(['padre_uuid' => ["Con sus hijos, el ítem superaría los {$menu->maxima_profundidad} niveles del menú."]]);
        }
    }

    /** Niveles que ocupa el ítem con toda su rama: 1 si no tiene hijos. */
    private function alturaDeRama(MenuItem $item): int
    {
        $altura = 1;
        $nivelBase = $this->repositorio->nivelDe($item->id);
        foreach ($this->repositorio->descendientes($item->id) as $descendiente) {
            $altura = max($altura, $this->repositorio->nivelDe($descendiente) - $nivelBase + 1);
        }

        return $altura;
    }

    private function validarPosicion(int $menuId, ?int $padreId, int $orden, ?int $exceptoId): void
    {
        if ($this->repositorio->posicionOcupada($menuId, $padreId, $orden, $exceptoId)) {
            throw ValidationException::withMessages(['orden' => ['Ya hay otro ítem en esa posición.']]);
        }
    }

    private function validarClave(int $sitioId, string $clave, ?int $exceptoId): void
    {
        if ($this->repositorio->claveEnUso($sitioId, $clave, $exceptoId)) {
            throw ValidationException::withMessages(['clave' => ['Ya existe un menú con esa clave en el sitio.']]);
        }
    }

    /** @throws ValidationException Si algún ítem ya está más hondo que la nueva profundidad máxima. */
    private function validarProfundidadMaxima(Menu $menu, int $nuevaMaxima): void
    {
        foreach ($menu->items()->pluck('id') as $id) {
            if ($this->repositorio->nivelDe((int) $id) > $nuevaMaxima) {
                throw ValidationException::withMessages(['maxima_profundidad' => ["El menú ya tiene ítems por debajo de {$nuevaMaxima} niveles."]]);
            }
        }
    }
}
