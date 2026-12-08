<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Menu as MenuCms;
use App\Models\Cms\MenuItem;
use App\Models\Menu;
use Database\Seeders\MenuSeeder;
use Database\Seeders\MenuTransparenciaSeeder;
use Database\Seeders\MenuUbicacionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * F7.7 · Migración del menú del sitio de `public.menus` al CMS, con prueba de equivalencia.
 *
 * Se siembra el menú real del sitio (principal, lateral de transparencia y mapa), se migra y se comprueba lo que importa:
 * que el sitio lea del CMS lo mismo que leía antes, que repetir la migración no pise lo editado, que la tabla de origen no
 * cambie y que, mientras el CMS no tenga el menú, el sitio siga leyendo el anterior.
 */
final class MigracionDelMenuTest extends TestCase
{
    use ConSitioDePrueba;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
        $this->seed([MenuUbicacionSeeder::class, MenuSeeder::class, MenuTransparenciaSeeder::class]);
    }

    /**
     * Corre el comando de migración.
     *
     * @param  array<string, bool>  $opciones
     * @return int Código de salida: 0 si todo bien, distinto de 0 si el menú del CMS no equivale al anterior.
     */
    private function migrar(array $opciones = []): int
    {
        return Artisan::call('cms:migrar-menu', $opciones);
    }

    /** @return list<array<string, mixed>> El menú de una ubicación tal como lo lee el sitio. */
    private function menuPublico(string $ubicacion): array
    {
        return $this->getJson("/api/v1/identidad/menu?ubicacion={$ubicacion}")->assertOk()->json('data');
    }

    /**
     * @param  list<array<string, mixed>>  $nodos
     * @return list<array<string, mixed>>
     */
    private function esencial(array $nodos): array
    {
        return array_map(fn (array $nodo): array => [
            'etiqueta' => $nodo['etiqueta'],
            'ruta' => $nodo['ruta'],
            'hijos' => $this->esencial($nodo['hijos'] ?? []),
        ], $nodos);
    }

    public function test_el_menu_del_cms_equivale_al_anterior_en_cada_ubicacion(): void
    {
        $antes = [];
        foreach (['principal', 'lateral', 'mapa_sitio'] as $ubicacion) {
            $antes[$ubicacion] = $this->esencial($this->menuPublico($ubicacion));
            $this->assertNotEmpty($antes[$ubicacion], "El menú «{$ubicacion}» sembrado no debería estar vacío.");
        }

        $this->assertSame(0, $this->migrar());

        foreach ($antes as $ubicacion => $esperado) {
            $this->assertSame($esperado, $this->esencial($this->menuPublico($ubicacion)), "El menú «{$ubicacion}» cambió al migrar.");
        }
        $this->assertSame(0, $this->migrar(['--verificar' => true]));
    }

    public function test_despues_de_migrar_el_sitio_lee_del_cms(): void
    {
        $this->assertSame(0, $this->migrar());
        $item = MenuItem::query()->where('etiqueta', 'Noticias')->firstOrFail();
        $item->update(['etiqueta' => 'Noticias y novedades']);

        $etiquetas = array_column($this->menuPublico('principal'), 'etiqueta');

        $this->assertContains('Noticias y novedades', $etiquetas);
        $this->assertNotContains('Noticias', $etiquetas);
    }

    public function test_un_item_agrupador_pasa_con_el_destino_almacenado_y_sale_sin_ruta(): void
    {
        $this->assertSame(0, $this->migrar());

        $grupo = MenuItem::query()->where('etiqueta', 'Nuestra Entidad')->firstOrFail();
        $this->assertSame('#', $grupo->url_externa);
        $publico = collect($this->menuPublico('principal'))->firstWhere('etiqueta', 'Nuestra Entidad');
        $this->assertIsArray($publico);
        $this->assertNull($publico['ruta']);
        $this->assertNotEmpty($publico['hijos']);
    }

    public function test_repetir_la_migracion_no_duplica_ni_pisa_lo_editado(): void
    {
        $this->assertSame(0, $this->migrar());
        $items = MenuItem::query()->count();
        MenuItem::query()->where('etiqueta', 'Noticias')->firstOrFail()->update(['etiqueta' => 'Editado en el CMS']);

        $this->assertNotSame(0, $this->migrar());

        $this->assertSame($items, MenuItem::query()->count());
        $this->assertTrue(MenuItem::query()->where('etiqueta', 'Editado en el CMS')->exists());
        $this->assertSame(3, MenuCms::query()->count());
    }

    public function test_la_tabla_de_origen_no_cambia(): void
    {
        $antes = DB::table('menus')->orderBy('id')->get()->map(fn (object $fila): array => (array) $fila)->all();

        $this->assertSame(0, $this->migrar());

        $despues = DB::table('menus')->orderBy('id')->get()->map(fn (object $fila): array => (array) $fila)->all();
        $this->assertSame($antes, $despues);
    }

    public function test_un_item_con_roles_no_se_copia_y_la_verificacion_lo_delata(): void
    {
        $rol = Role::findOrCreate('editor-prueba', 'web');
        Menu::query()->where('slug', 'noticias')->firstOrFail()->rolesAsignados()->sync([$rol->id]);

        $this->assertNotSame(0, $this->migrar());
        $this->assertStringContainsString('tiene roles asignados', Artisan::output());

        $this->assertFalse(MenuItem::query()->where('etiqueta', 'Noticias')->exists());
    }

    public function test_el_nivel_maximo_del_menu_cubre_la_profundidad_de_lo_copiado(): void
    {
        $this->assertSame(0, $this->migrar());

        $lateral = MenuCms::query()->where('clave', 'lateral')->firstOrFail();
        $this->assertGreaterThanOrEqual(3, $lateral->maxima_profundidad);
        $this->assertSame(
            (int) MenuItem::query()->where('menu_id', $lateral->id)->count(),
            (int) $lateral->items()->count(),
        );
    }

    public function test_sin_menu_en_el_cms_el_sitio_sigue_leyendo_el_anterior(): void
    {
        $this->assertSame(0, MenuCms::query()->count());

        $this->assertNotEmpty($this->menuPublico('principal'));
    }

    public function test_el_menu_del_panel_no_se_migra_ni_cambia_de_origen(): void
    {
        $this->assertSame(0, $this->migrar());
        $this->assertFalse(MenuCms::query()->where('clave', 'panel')->exists());
        $this->getJson('/api/v1/identidad/menu?rol=panel')->assertOk();
    }

    public function test_sin_sitio_principal_no_hace_nada(): void
    {
        DB::table('cms.sitio')->delete();

        $this->assertSame(0, $this->migrar());
        $this->assertStringContainsString('No hay sitio principal', Artisan::output());

        $this->assertSame(0, MenuCms::query()->count());
    }
}
