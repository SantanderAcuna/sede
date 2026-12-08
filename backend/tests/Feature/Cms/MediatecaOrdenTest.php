<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Enums\OrdenDeMedios;
use App\Models\Cms\Medio;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * El orden de la lista de la mediateca del panel (auditoría de Mediateca, A-7).
 *
 * La API aceptaba `q`, `tipo` y `por_pagina` pero no un orden, y el panel no podía ordenar más que la página que veía. El parámetro
 * `orden` es una lista cerrada (`OrdenDeMedios`); lo que no esté en ella se rechaza y todos los órdenes desempatan por `id`, para que
 * la paginación sea estable.
 */
final class MediatecaOrdenTest extends TestCase
{
    use ConSitioDePrueba;
    use ConVersionesDePrueba;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
        $this->prepararLaPagina();
        Storage::fake((string) config('filesystems.default'));
    }

    private function gestor(): User
    {
        return $this->usuarioCon(['archivos.ver', 'archivos.crear']);
    }

    private function rutaMedios(string $consulta = ''): string
    {
        return "/api/v1/panel/cms/sitios/{$this->sitio->uuid}/medios".($consulta === '' ? '' : '?'.$consulta);
    }

    /**
     * Sube un CSV distinto cada vez (su hash no se repite; `$numero` lo distingue cuando el nombre y la fecha coinciden) y fija su fecha de
     * creación, para que el orden por fecha no dependa del reloj.
     */
    private function subirConFecha(User $usuario, string $nombre, string $fecha, int $numero = 0): string
    {
        $ruta = (string) tempnam(sys_get_temp_dir(), 'md');
        file_put_contents($ruta, "id,valor\n{$nombre},{$fecha},{$numero}\n");
        $uuid = (string) $this->actingAs($usuario)
            ->post($this->rutaMedios(), ['archivo' => new UploadedFile($ruta, "{$nombre}.csv", null, null, true), 'nombre' => $nombre], ['Accept' => 'application/json'])
            ->assertCreated()->json('data.uuid');
        Medio::query()->where('uuid', $uuid)->update(['created_at' => $fecha]);

        return $uuid;
    }

    /**
     * @return list<string> Los nombres de la página, en el orden en que llegan.
     */
    private function nombres(User $usuario, string $consulta = ''): array
    {
        return $this->actingAs($usuario)->getJson($this->rutaMedios($consulta))->assertOk()->json('data.*.nombre');
    }

    private function conTresMedios(): User
    {
        $gestor = $this->gestor();
        $this->subirConFecha($gestor, 'Beta', '2026-12-02 10:00:00+00');
        $this->subirConFecha($gestor, 'alfa', '2026-12-03 10:00:00+00');
        $this->subirConFecha($gestor, 'Gamma', '2026-12-01 10:00:00+00');

        return $gestor;
    }

    public function test_sin_orden_la_lista_sigue_mostrando_lo_mas_reciente_primero(): void
    {
        $gestor = $this->conTresMedios();

        $this->assertSame(['alfa', 'Beta', 'Gamma'], $this->nombres($gestor));
        $this->assertSame(['alfa', 'Beta', 'Gamma'], $this->nombres($gestor, 'orden=recientes'));
    }

    public function test_antiguos_primero_invierte_las_fechas(): void
    {
        $this->assertSame(['Gamma', 'Beta', 'alfa'], $this->nombres($this->conTresMedios(), 'orden=antiguos'));
    }

    public function test_por_nombre_ordena_sin_distinguir_mayusculas_de_minusculas(): void
    {
        $gestor = $this->conTresMedios();

        $this->assertSame(['alfa', 'Beta', 'Gamma'], $this->nombres($gestor, 'orden=nombre'));
        $this->assertSame(['Gamma', 'Beta', 'alfa'], $this->nombres($gestor, 'orden=nombre_desc'));
    }

    public function test_el_orden_se_combina_con_la_busqueda_y_el_filtro_de_tipo(): void
    {
        $gestor = $this->conTresMedios();

        $this->assertSame(['alfa', 'Beta', 'Gamma'], $this->nombres($gestor, 'orden=nombre&q=a'));
        $this->assertSame(['Gamma', 'Beta', 'alfa'], $this->nombres($gestor, 'orden=nombre_desc&q=a'));
        $this->assertSame(['Beta'], $this->nombres($gestor, 'orden=nombre&q=ta'));
        $this->assertSame([], $this->nombres($gestor, 'orden=nombre&tipo=imagen'));
        $this->assertSame(['Gamma', 'Beta', 'alfa'], $this->nombres($gestor, 'orden=antiguos&tipo=documento'));
    }

    public function test_un_orden_fuera_de_la_lista_se_rechaza_con_422_y_no_ordena_por_cualquier_columna(): void
    {
        $gestor = $this->conTresMedios();

        foreach (['precio', 'created_at', 'nombre; drop table cms.medio', 'RECIENTES', '1'] as $invalido) {
            $this->actingAs($gestor)->getJson($this->rutaMedios('orden='.rawurlencode($invalido)))
                ->assertStatus(422)->assertJsonValidationErrors('orden');
        }
        $this->assertSame(3, Medio::query()->count());
    }

    public function test_un_orden_vacio_cuenta_como_ausente(): void
    {
        $this->assertSame(['alfa', 'Beta', 'Gamma'], $this->nombres($this->conTresMedios(), 'orden='));
    }

    public function test_la_paginacion_no_repite_ni_salta_filas_cuando_hay_empates(): void
    {
        $gestor = $this->gestor();
        foreach ([1, 2, 3, 4, 5] as $numero) {
            $this->subirConFecha($gestor, 'Igual', '2026-12-05 10:00:00+00', $numero);
        }

        foreach (OrdenDeMedios::cases() as $orden) {
            $vistos = [];
            foreach ([1, 2, 3] as $pagina) {
                $uuids = $this->actingAs($gestor)->getJson($this->rutaMedios("orden={$orden->value}&por_pagina=2&page={$pagina}"))->assertOk()->json('data.*.uuid');
                $vistos = [...$vistos, ...$uuids];
            }
            $this->assertCount(5, $vistos, "orden {$orden->value}: faltan o sobran filas");
            $this->assertSame($vistos, array_values(array_unique($vistos)), "orden {$orden->value}: una fila se repite entre páginas");
        }
    }

    public function test_el_orden_exige_el_mismo_permiso_que_la_lista(): void
    {
        $this->conTresMedios();

        $this->actingAs($this->usuarioCon([]))->getJson($this->rutaMedios('orden=nombre'))->assertForbidden();
    }

    public function test_el_valor_por_defecto_del_enum_es_el_orden_historico(): void
    {
        $this->assertSame(OrdenDeMedios::RECIENTES, OrdenDeMedios::porDefecto());
        $this->assertSame(['recientes', 'antiguos', 'nombre', 'nombre_desc'], array_map(static fn (OrdenDeMedios $o): string => $o->value, OrdenDeMedios::cases()));
    }
}
