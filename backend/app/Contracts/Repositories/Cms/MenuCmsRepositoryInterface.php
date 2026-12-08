<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Sitio;
use Illuminate\Support\Collection;

/** Acceso a los menús del CMS y a sus ítems. */
interface MenuCmsRepositoryInterface
{
    /**
     * Los menús del sitio con su cantidad de ítems, ordenados por ubicación y orden.
     *
     * @return Collection<int, Menu>
     */
    public function deSitio(Sitio $sitio): Collection;

    /** El menú con su ubicación cargada y sus ítems sin retirar (con su página, si la tienen), ordenados por padre y orden. */
    public function conItems(Menu $menu): Menu;

    /** Id de la ubicación activa con ese código, o `null` si no existe. */
    public function ubicacionId(string $codigo): ?int;

    /** Id de la página de ese sitio con ese uuid, o `null` si no pertenece al sitio. */
    public function paginaId(int $sitioId, string $uuid): ?int;

    /** Id del ítem de ese menú con ese uuid, o `null` si no pertenece al menú. */
    public function itemId(int $menuId, string $uuid): ?int;

    /** Cantidad de niveles entre el ítem y la raíz, contando el propio ítem (la raíz vale 1). */
    public function nivelDe(int $itemId): int;

    /**
     * Ids de todos los descendientes del ítem, a cualquier profundidad.
     *
     * @return list<int>
     */
    public function descendientes(int $itemId): array;

    /** Siguiente `orden` libre entre los hijos de ese padre (o entre las raíces si es `null`). */
    public function siguienteOrden(int $menuId, ?int $padreId): int;

    /** Indica si ya hay un ítem en esa posición, sin contar `$exceptoId`. */
    public function posicionOcupada(int $menuId, ?int $padreId, int $orden, ?int $exceptoId): bool;

    /** Indica si ya existe un menú del sitio con esa clave, sin contar `$exceptoId`. */
    public function claveEnUso(int $sitioId, string $clave, ?int $exceptoId): bool;

    /** @param array<string, mixed> $campos Columnas de `cms.menu`. */
    public function crearMenu(array $campos): Menu;

    /** @param array<string, mixed> $campos Columnas de `cms.menu`. */
    public function actualizarMenu(Menu $menu, array $campos): Menu;

    /** @param array<string, mixed> $campos Columnas de `cms.menu_item`. */
    public function crearItem(array $campos): MenuItem;

    /** @param array<string, mixed> $campos Columnas de `cms.menu_item`. */
    public function actualizarItem(MenuItem $item, array $campos): MenuItem;

    /** Indica si el ítem tiene hijos sin retirar. */
    public function tieneHijosActivos(MenuItem $item): bool;
}
