<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\MenuCmsRepositoryInterface;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Pagina;
use App\Models\Cms\Sitio;
use App\Models\Cms\UbicacionMenu;
use Illuminate\Support\Collection;

/** Implementación Eloquent de los menús del CMS. */
final class MenuCmsRepository implements MenuCmsRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function deSitio(Sitio $sitio): Collection
    {
        return Menu::query()->with('ubicacion')->withCount('items')
            ->where('sitio_id', $sitio->id)->orderBy('ubicacion_menu_id')->orderBy('orden')->orderBy('id')->get();
    }

    public function conItems(Menu $menu): Menu
    {
        return $menu->load([
            'ubicacion',
            'items' => fn ($consulta) => $consulta->whereNull('retirado_en')->with(['pagina', 'padre'])->orderByRaw('menu_item_padre_id NULLS FIRST')->orderBy('orden')->orderBy('id'),
        ]);
    }

    public function ubicacionId(string $codigo): ?int
    {
        $id = UbicacionMenu::query()->where('codigo', $codigo)->value('id');

        return $id === null ? null : (int) $id;
    }

    public function paginaId(int $sitioId, string $uuid): ?int
    {
        $id = Pagina::query()->where('sitio_id', $sitioId)->where('uuid', $uuid)->value('id');

        return $id === null ? null : (int) $id;
    }

    public function itemId(int $menuId, string $uuid): ?int
    {
        $id = MenuItem::query()->where('menu_id', $menuId)->where('uuid', $uuid)->value('id');

        return $id === null ? null : (int) $id;
    }

    public function nivelDe(int $itemId): int
    {
        $nivel = 0;
        $actual = $itemId;
        while ($actual !== null) {
            $nivel++;
            $padre = MenuItem::query()->where('id', $actual)->value('menu_item_padre_id');
            $actual = $padre === null ? null : (int) $padre;
        }

        return $nivel;
    }

    /**
     * {@inheritDoc}
     */
    public function descendientes(int $itemId): array
    {
        $encontrados = [];
        $pendientes = [$itemId];
        while ($pendientes !== []) {
            /** @var list<int> $hijos */
            $hijos = MenuItem::query()->whereIn('menu_item_padre_id', $pendientes)->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $encontrados = [...$encontrados, ...$hijos];
            $pendientes = $hijos;
        }

        return $encontrados;
    }

    public function siguienteOrden(int $menuId, ?int $padreId): int
    {
        $maximo = MenuItem::query()->where('menu_id', $menuId)
            ->when($padreId === null, fn ($q) => $q->whereNull('menu_item_padre_id'), fn ($q) => $q->where('menu_item_padre_id', $padreId))
            ->max('orden');

        return $maximo === null ? 1 : (int) $maximo + 1;
    }

    public function posicionOcupada(int $menuId, ?int $padreId, int $orden, ?int $exceptoId): bool
    {
        return MenuItem::query()->where('menu_id', $menuId)->where('orden', $orden)
            ->when($padreId === null, fn ($q) => $q->whereNull('menu_item_padre_id'), fn ($q) => $q->where('menu_item_padre_id', $padreId))
            ->when($exceptoId !== null, fn ($q) => $q->where('id', '<>', $exceptoId))
            ->exists();
    }

    public function claveEnUso(int $sitioId, string $clave, ?int $exceptoId): bool
    {
        return Menu::query()->where('sitio_id', $sitioId)->where('clave', $clave)
            ->when($exceptoId !== null, fn ($q) => $q->where('id', '<>', $exceptoId))
            ->exists();
    }

    /**
     * {@inheritDoc}
     */
    public function crearMenu(array $campos): Menu
    {
        return $this->conItems(Menu::create($campos)->refresh());
    }

    /**
     * {@inheritDoc}
     */
    public function actualizarMenu(Menu $menu, array $campos): Menu
    {
        $menu->update($campos);

        return $this->conItems($menu->refresh());
    }

    /**
     * {@inheritDoc}
     */
    public function crearItem(array $campos): MenuItem
    {
        return MenuItem::create($campos)->refresh()->load(['pagina', 'padre']);
    }

    /**
     * {@inheritDoc}
     */
    public function actualizarItem(MenuItem $item, array $campos): MenuItem
    {
        $item->update($campos);

        return $item->refresh()->load(['pagina', 'padre']);
    }

    public function tieneHijosActivos(MenuItem $item): bool
    {
        return MenuItem::query()->where('menu_item_padre_id', $item->id)->whereNull('retirado_en')->exists();
    }
}
