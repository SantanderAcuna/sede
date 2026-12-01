<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Contracts\Repositories\MenuRepositoryInterface;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;

/**
 * Implementación Eloquent del repositorio de Menú.
 */
final class MenuRepository implements MenuRepositoryInterface
{
    /**
     * Obtiene el árbol de menú visible.
     *
     * @param  string|null  $rol  Filtrar por rol (sitio, panel, admin). Null = todos.
     * @return Collection<int, Menu>
     */
    public function getVisibleTree(?string $rol = null, ?string $ubicacion = 'principal'): Collection
    {
        if (in_array($rol, ['panel', 'admin'], true)) {
            return Menu::query()
                ->where('ambito', 'panel')
                ->where('activo', true)
                ->whereNull('retirado_en')
                ->roots()
                ->with(['ubicacion', 'hijos' => fn ($q) => $q->where('activo', true)->whereNull('retirado_en')->orderBy('orden')])
                ->orderBy('orden')
                ->get();
        }

        return Menu::query()
            ->sitio($ubicacion)
            ->roots()
            ->with([
                'ubicacion',
                'hijos' => fn ($q) => $q->sitio($ubicacion)->orderBy('orden'),
                'hijos.hijos' => fn ($q) => $q->sitio($ubicacion)->orderBy('orden'),
            ])
            ->orderBy('orden')
            ->get();
    }

    public function getSitemap(): Collection
    {
        return Menu::query()
            ->sitio()
            ->where('en_sitemap', true)
            ->whereNotNull('ruta')
            ->with('ubicacion')
            ->orderBy('orden')
            ->get();
    }
}
