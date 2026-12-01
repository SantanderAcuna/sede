<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuUbicacion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Menú de navegación de la sede.
 *
 * Fase 2: cada ítem declara ámbito (`sitio`/`panel`), ubicación, estado y flags
 * de publicación. El menú del sitio se administra desde el panel; el del panel
 * sigue en código (`AdminLayout.vue`) y aquí solo queda como dato histórico.
 *
 * Es idempotente: la clave es `slug`; además sincroniza los roles de acceso en
 * `menu_role` a partir del JSON legado, que se conserva hasta F7.
 */
final class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $principal = MenuUbicacion::query()->where('codigo', 'principal')->value('id');
        $mapa = MenuUbicacion::query()->where('codigo', 'mapa_sitio')->value('id');

        $sitioItems = [
            ['slug' => 'inicio', 'etiqueta' => 'Inicio', 'ruta' => '/', 'orden' => 1],
            ['slug' => 'tramites', 'etiqueta' => 'Trámites y servicios', 'ruta' => '/tramites', 'orden' => 2],
            ['slug' => 'transparencia', 'etiqueta' => 'Transparencia', 'ruta' => '/transparencia', 'orden' => 3],
            ['slug' => 'contacto', 'etiqueta' => 'Contacto', 'ruta' => '/contacto', 'orden' => 4],
        ];

        foreach ($sitioItems as $item) {
            Menu::updateOrCreate(['slug' => $item['slug']], [
                ...$item,
                'visible' => true,
                'activo' => true,
                'ambito' => 'sitio',
                'ubicacion_id' => $principal,
                'en_sitemap' => true,
                'en_mapa_sitio' => true,
                'tipo' => 'interno',
                'roles' => null,
            ]);
        }

        $panelItems = [
            ['slug' => 'panel-inicio', 'etiqueta' => 'Dashboard', 'ruta' => '/admin', 'orden' => 1, 'roles' => ['panel', 'admin']],
            ['slug' => 'panel-tramites', 'etiqueta' => 'Trámites', 'ruta' => '/admin/tramites', 'orden' => 2, 'roles' => ['panel', 'admin']],
            ['slug' => 'panel-entidad', 'etiqueta' => 'Entidad', 'ruta' => '/admin/configuracion/entidad', 'orden' => 3, 'roles' => ['admin']],
            ['slug' => 'panel-usuarios', 'etiqueta' => 'Usuarios', 'ruta' => '/admin/usuarios', 'orden' => 4, 'roles' => ['admin']],
        ];

        foreach ($panelItems as $item) {
            $menu = Menu::updateOrCreate(['slug' => $item['slug']], [
                ...$item,
                'visible' => true,
                'activo' => true,
                'ambito' => 'panel',
                'ubicacion_id' => $principal,
                'en_sitemap' => false,
                'en_mapa_sitio' => false,
                'tipo' => 'interno',
            ]);

            if (Schema::hasTable('roles')) {
                $nombres = in_array('admin', $item['roles'], true) ? ['admin', 'super-admin'] : [];
                $ids = Role::query()->whereIn('name', $nombres)->pluck('id')->all();
                $menu->rolesAsignados()->sync($ids);
            }
        }

        // Una fila para el índice del mapa del sitio: el sitio la usa como
        // entrada del endpoint, no como enlace de navegación visible.
        Menu::updateOrCreate(['slug' => 'mapa-del-sitio'], [
            'etiqueta' => 'Mapa del sitio',
            'ruta' => '/mapa-del-sitio',
            'descripcion' => 'Índice de las páginas publicadas',
            'orden' => 900,
            'visible' => true,
            'activo' => true,
            'ambito' => 'sitio',
            'ubicacion_id' => $mapa,
            'en_sitemap' => true,
            'en_mapa_sitio' => true,
            'tipo' => 'interno',
            'roles' => null,
        ]);
    }
}
