<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuUbicacion;
use Illuminate\Database\Seeder;

/**
 * Índice de transparencia construido desde la matriz de trazabilidad normativa
 * (`01_Matriz_Trazabilidad_Normativa.xlsx`, columnas B y C).
 *
 * La columna B son las secciones del menú de transparencia (información de la
 * entidad, normativa, contratación, planeación, trámites, Participa, datos
 * abiertos, grupos de interés, reporte, información tributaria) y la columna C
 * sus elementos. Se siembran como hijos de la opción normada «Transparencia»
 * del menú principal: el encabezado conserva sus siete opciones y el despliegue
 * de Transparencia muestra las doce secciones de la matriz.
 *
 * Un elemento con página propia en el sitio declara su `ruta` en el JSON; el
 * resto apunta al índice `/transparencia` hasta que su página se publique.
 */
final class MenuTransparenciaSeeder extends Seeder
{
    public function run(): void
    {
        $lateral = MenuUbicacion::query()->where('codigo', 'lateral')->value('id');
        if ($lateral === null) {
            return;
        }

        $datos = json_decode((string) file_get_contents(database_path('seeders/data/menu_transparencia.json')), true);
        if (! is_array($datos)) {
            return;
        }

        $raiz = Menu::updateOrCreate(['slug' => 'transparencia-indice'], [
            'etiqueta' => 'Transparencia',
            'ruta' => '/transparencia',
            'descripcion' => 'Índice de la información pública (matriz ITA, columnas B y C).',
            'orden' => 1,
            'visible' => true,
            'activo' => true,
            'retirado_en' => null,
            'ambito' => 'sitio',
            'ubicacion_id' => $lateral,
            'en_sitemap' => false,
            'en_mapa_sitio' => false,
            'tipo' => 'interno',
            'roles' => null,
        ]);

        // La página de Transparencia de referencia tiene diez bloques (1–10).
        // Si una versión anterior dejó secciones de Atención/Noticias, se retiran.
        $validos = ['transparencia-indice'];
        foreach ($datos as $seccion) {
            $validos[] = $seccion['slug'];
            foreach ($seccion['items'] as $item) {
                $validos[] = $item['slug'];
            }
        }
        Menu::query()
            ->where('ubicacion_id', $lateral)
            ->where('slug', 'like', 'transparencia-%')
            ->whereNotIn('slug', $validos)
            ->whereNull('retirado_en')
            ->update([
                'activo' => false,
                'retirado_en' => now(),
                'motivo_retiro' => 'Bloque retirado del índice de transparencia (matriz 1–10).',
            ]);

        foreach ($datos as $indice => $seccion) {
            $menuSeccion = Menu::updateOrCreate(['slug' => $seccion['slug']], [
                'etiqueta' => mb_substr((string) $seccion['titulo'], 0, 255),
                'ruta' => '/transparencia',
                'orden' => $indice + 1,
                'menu_id' => $raiz->id,
                'visible' => true,
                'activo' => true,
                'retirado_en' => null,
                'ambito' => 'sitio',
                'ubicacion_id' => $lateral,
                'en_sitemap' => false,
                'en_mapa_sitio' => false,
                'tipo' => 'interno',
                'roles' => null,
            ]);

            foreach ($seccion['items'] as $orden => $item) {
                Menu::updateOrCreate(['slug' => $item['slug']], [
                    'etiqueta' => mb_substr((string) $item['etiqueta'], 0, 255),
                    'ruta' => $item['ruta'] ?? '/transparencia',
                    'orden' => $orden + 1,
                    'menu_id' => $menuSeccion->id,
                    'visible' => true,
                    'activo' => true,
                    'retirado_en' => null,
                    'ambito' => 'sitio',
                    'ubicacion_id' => $lateral,
                    'en_sitemap' => false,
                    'en_mapa_sitio' => false,
                    'tipo' => 'interno',
                    'roles' => null,
                ]);
            }
        }
    }
}
