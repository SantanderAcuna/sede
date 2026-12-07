<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MenuUbicacion;
use Illuminate\Database\Seeder;

/**
 * Catálogo de ubicaciones del menú, alineado con `cms.ubicacion_menu` (F7).
 *
 * Solo `principal` y `mapa_sitio` se usan en F2; las demás quedan listas para
 * topbar, menú destacado, lateral, migas y pie cuando llegue el CMS.
 */
final class MenuUbicacionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['codigo' => 'principal', 'nombre' => 'Menú principal del encabezado', 'orden' => 1],
            ['codigo' => 'topbar', 'nombre' => 'Barra superior con enlace a GOV.CO', 'orden' => 2],
            ['codigo' => 'menu_destacado', 'nombre' => 'Menú destacado del encabezado', 'orden' => 3],
            ['codigo' => 'lateral', 'nombre' => 'Menú lateral de la sección', 'orden' => 4],
            ['codigo' => 'migas', 'nombre' => 'Migas de pan', 'orden' => 5],
            ['codigo' => 'mapa_sitio', 'nombre' => 'Índice del mapa del sitio', 'orden' => 6],
            ['codigo' => 'pie', 'nombre' => 'Enlaces del pie de página', 'orden' => 7],
        ] as $ubicacion) {
            MenuUbicacion::updateOrCreate(['codigo' => $ubicacion['codigo']], $ubicacion);
        }
    }
}
