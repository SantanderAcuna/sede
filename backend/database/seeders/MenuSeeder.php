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
 * F2: el menú público se administra desde el panel y se siembra con la misma
 * estructura normada que tenía `sitio/app/config/sitemap.ts` (Anexo 2 §4.1.2):
 * Transparencia, Servicios a la Ciudadanía y Participa, con PQRSD, Normativa y
 * Noticias después. Así el traslado a la base de datos no cambia la navegación.
 *
 * El menú del panel se conserva como dato histórico; la navegación del panel
 * sigue en `AdminLayout.vue` con `PERMISO_POR_RUTA`.
 */
final class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $principal = MenuUbicacion::query()->where('codigo', 'principal')->value('id');
        $mapa = MenuUbicacion::query()->where('codigo', 'mapa_sitio')->value('id');

        $item = function (array $datos, ?Menu $padre = null, array $roles = []) use ($principal): Menu {
            $menu = Menu::updateOrCreate(['slug' => $datos['slug']], [
                ...$datos,
                'menu_id' => $padre?->id,
                'visible' => true,
                'activo' => true,
                'ambito' => 'sitio',
                'ubicacion_id' => $principal,
                'en_mapa_sitio' => $datos['en_mapa_sitio'] ?? true,
                'tipo' => 'interno',
                'roles' => null,
            ]);
            if ($roles !== [] && Schema::hasTable('roles')) {
                $menu->rolesAsignados()->sync(Role::query()->whereIn('name', $roles)->pluck('id')->all());
            }

            return $menu;
        };

        // 7 opciones principales (CAG-09/FUN-012). Transparencia es un enlace
        // directo a su página: sus ocho bloques viven dentro de la página, no
        // en un desplegable del nav.
        $item(['slug' => 'inicio', 'etiqueta' => 'Inicio', 'ruta' => '/', 'orden' => 1, 'en_sitemap' => true]);
        $item(['slug' => 'transparencia', 'etiqueta' => 'Transparencia y acceso a la información pública', 'ruta' => '/transparencia', 'orden' => 2, 'en_sitemap' => false]);

        $atencion = $item(['slug' => 'atencion-servicios', 'etiqueta' => 'Atención y Servicios a la Ciudadanía', 'ruta' => null, 'orden' => 3, 'en_sitemap' => false]);
        $item(['slug' => 'tramites', 'etiqueta' => 'Trámites y servicios', 'ruta' => '/tramites', 'orden' => 1, 'en_sitemap' => true], $atencion);
        $item(['slug' => 'atencion', 'etiqueta' => 'Canales de atención', 'ruta' => '/atencion', 'orden' => 2, 'en_sitemap' => true], $atencion);
        $item(['slug' => 'realizar-una-peticion', 'etiqueta' => 'Realizar una petición', 'ruta' => '/realizar-una-peticion', 'orden' => 3, 'en_sitemap' => true], $atencion);
        $item(['slug' => 'seguimiento', 'etiqueta' => 'Seguimiento de una solicitud', 'ruta' => '/seguimiento', 'orden' => 4, 'en_sitemap' => false], $atencion);
        $item(['slug' => 'pqrsd', 'etiqueta' => 'PQRSD', 'ruta' => '/pqrsd', 'orden' => 5, 'en_sitemap' => true], $atencion);

        $participa = $item(['slug' => 'participa', 'etiqueta' => 'Participa', 'ruta' => '/participa', 'orden' => 4, 'en_sitemap' => true]);
        foreach ([
            ['identificacion-de-problemas', 'Participación para la identificación de problemas y diagnóstico de necesidades'],
            ['presupuesto-participativo', 'Planeación y/o presupuesto participativo'],
            ['consulta-ciudadana', 'Participación y consulta ciudadana de proyectos, normas, políticas o programas'],
            ['innovacion-abierta', 'Colaboración e innovación abierta'],
            ['rendicion-de-cuentas', 'Rendición de cuentas'],
            ['control-ciudadano', 'Control ciudadano'],
        ] as $indice => [$slug, $etiqueta]) {
            $item([
                'slug' => 'participa-'.$slug,
                'etiqueta' => $etiqueta,
                'ruta' => '/participa/'.$slug,
                'orden' => $indice + 1,
                'en_sitemap' => false,
            ], $participa);
        }

        $nuestra = $item(['slug' => 'nuestra-entidad', 'etiqueta' => 'Nuestra Entidad', 'ruta' => null, 'orden' => 5, 'en_sitemap' => false]);
        $item(['slug' => 'nuestra-informacion', 'etiqueta' => 'Información institucional', 'ruta' => '/transparencia#informacion-de-la-entidad', 'orden' => 1, 'en_sitemap' => false], $nuestra);
        $item(['slug' => 'nuestra-dependencias', 'etiqueta' => 'Dependencias', 'ruta' => '/dependencias', 'orden' => 2, 'en_sitemap' => true], $nuestra);
        $item(['slug' => 'nuestra-organigrama', 'etiqueta' => 'Organigrama', 'ruta' => '/transparencia/informacion-entidad/organigrama', 'orden' => 3, 'en_sitemap' => true], $nuestra);
        $item(['slug' => 'nuestra-directorio-institucional', 'etiqueta' => 'Directorio institucional', 'ruta' => '/transparencia/informacion-entidad/directorio-institucional', 'orden' => 4, 'en_sitemap' => true], $nuestra);
        $item(['slug' => 'nuestra-directorio-servidores', 'etiqueta' => 'Directorio de servidores públicos', 'ruta' => '/transparencia/informacion-entidad/directorio-servidores', 'orden' => 5, 'en_sitemap' => true], $nuestra);
        $item(['slug' => 'nuestra-sedes', 'etiqueta' => 'Sedes', 'ruta' => '/sedes', 'orden' => 6, 'en_sitemap' => true], $nuestra);
        $item(['slug' => 'nuestra-normativa', 'etiqueta' => 'Normativa', 'ruta' => '/normativa', 'orden' => 7, 'en_sitemap' => true], $nuestra);

        $item(['slug' => 'normativa', 'etiqueta' => 'Normativa', 'ruta' => '/normativa', 'orden' => 6, 'en_sitemap' => true]);
        $item(['slug' => 'noticias', 'etiqueta' => 'Noticias', 'ruta' => '/noticias', 'orden' => 7, 'en_sitemap' => true]);

        // Entradas del sembrador anterior que ya no pertenecen al menú normado.
        Menu::query()
            ->where('ambito', 'sitio')
            ->whereNull('retirado_en')
            ->where('slug', 'not like', 'transparencia-%')
            ->whereNotIn('slug', [
                'inicio', 'transparencia', 'atencion-servicios', 'participa', 'nuestra-entidad', 'normativa', 'noticias',
                'tramites', 'atencion', 'realizar-una-peticion', 'seguimiento', 'pqrsd', 'mapa-del-sitio',
                'participa-identificacion-de-problemas', 'participa-presupuesto-participativo',
                'participa-consulta-ciudadana', 'participa-innovacion-abierta',
                'participa-rendicion-de-cuentas', 'participa-control-ciudadano',
                'nuestra-informacion', 'nuestra-dependencias', 'nuestra-organigrama',
                'nuestra-directorio-institucional', 'nuestra-directorio-servidores', 'nuestra-sedes', 'nuestra-normativa',
            ])
            ->update([
                'activo' => false,
                'retirado_en' => now(),
                'motivo_retiro' => 'Entrada heredada reemplazada por el menú normado de la Fase 2.',
            ]);

        // Menú del panel: dato histórico, no gobierna la navegación del panel.
        foreach ([
            ['panel-inicio', 'Dashboard', '/admin', 1, ['panel', 'admin']],
            ['panel-tramites', 'Trámites', '/admin/tramites', 2, ['panel', 'admin']],
            ['panel-entidad', 'Entidad', '/admin/configuracion/entidad', 3, ['admin']],
            ['panel-usuarios', 'Usuarios', '/admin/usuarios', 4, ['admin']],
        ] as [$slug, $etiqueta, $ruta, $orden, $roles]) {
            $panel = Menu::updateOrCreate(['slug' => $slug], [
                'etiqueta' => $etiqueta,
                'ruta' => $ruta,
                'orden' => $orden,
                'visible' => true,
                'activo' => true,
                'ambito' => 'panel',
                'ubicacion_id' => $principal,
                'en_sitemap' => false,
                'en_mapa_sitio' => false,
                'tipo' => 'interno',
                'roles' => $roles,
            ]);
            if (Schema::hasTable('roles')) {
                $nombres = in_array('admin', $roles, true) ? ['admin', 'super-admin'] : [];
                $panel->rolesAsignados()->sync(Role::query()->whereIn('name', $nombres)->pluck('id')->all());
            }
        }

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
