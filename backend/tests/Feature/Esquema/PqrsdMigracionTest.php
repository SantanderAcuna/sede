<?php

declare(strict_types=1);

namespace Tests\Feature\Esquema;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * El esquema `pqrsd` se retrocede y se vuelve a hacer (up → down → up) y sus enumeraciones tienen
 * CHECK: la base rechaza lo que el código nunca debería escribir.
 */
final class PqrsdMigracionTest extends TestCase
{
    use RefreshDatabase;

    private const TABLAS = [
        'pqrsd.radicado_contador', 'pqrsd.solicitud', 'pqrsd.anexo', 'pqrsd.evento', 'pqrsd.acuse_recibo',
    ];

    public function test_las_migraciones_se_retroceden_y_se_repiten(): void
    {
        $esquema = require database_path('migrations/2026_12_03_000001_pqrsd_esquema_y_solicitud.php');
        $colgantes = require database_path('migrations/2026_12_03_000002_pqrsd_anexo_evento_y_acuse.php');

        foreach (self::TABLAS as $tabla) {
            $this->assertTrue(Schema::hasTable($tabla), "Falta {$tabla}.");
        }

        $colgantes->down();
        $esquema->down();
        foreach (self::TABLAS as $tabla) {
            $this->assertFalse(Schema::hasTable($tabla), "{$tabla} sigue existiendo tras el down.");
        }
        $this->assertFalse((bool) DB::scalar("select exists (select 1 from pg_namespace where nspname = 'pqrsd')"));

        $esquema->up();
        $colgantes->up();
        foreach (self::TABLAS as $tabla) {
            $this->assertTrue(Schema::hasTable($tabla), "{$tabla} no volvió con el up.");
        }
    }

    public function test_la_base_rechaza_un_tipo_de_solicitud_fuera_del_catalogo(): void
    {
        $this->expectException(QueryException::class);

        DB::table('pqrsd.solicitud')->insert([
            'radicado_anio' => 2026, 'radicado_consecutivo' => 1, 'codigo_seguimiento' => 'AAAAA-AAAAA-AAAAA-AAAAA',
            'tipo' => 'chisme', 'objeto' => 'x', 'aceptacion_condiciones_en' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_el_radicado_de_un_anio_no_se_repite(): void
    {
        $fila = static fn (string $codigo): array => [
            'radicado_anio' => 2026, 'radicado_consecutivo' => 7, 'codigo_seguimiento' => $codigo,
            'tipo' => 'queja', 'objeto' => 'x', 'aceptacion_condiciones_en' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ];
        DB::table('pqrsd.solicitud')->insert($fila('AAAAA-AAAAA-AAAAA-AAAAA'));

        $this->expectException(QueryException::class);
        DB::table('pqrsd.solicitud')->insert($fila('BBBBB-BBBBB-BBBBB-BBBBB'));
    }

    /** Las solicitudes se conservan por ley: repetir el `up()` no puede borrar el esquema ni sus filas. */
    /** Inserta una solicitud mínima con un objeto reconocible. */
    private function insertarSolicitud(string $objeto): void
    {
        DB::table('pqrsd.solicitud')->insert([
            'radicado_anio' => 2026, 'radicado_consecutivo' => 9, 'codigo_seguimiento' => 'CCCCC-CCCCC-CCCCC-CCCCC',
            'tipo' => 'queja', 'objeto' => $objeto, 'aceptacion_condiciones_en' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /**
     * En desarrollo y en pruebas el `up()` rehace el esquema, igual que `migrate:fresh` rehace
     * `public`: si la forma de las tablas cambia, nadie tiene que borrar `pqrsd` a mano.
     */
    public function test_en_pruebas_repetir_el_up_rehace_el_esquema(): void
    {
        $this->insertarSolicitud('desechable');

        (require database_path('migrations/2026_12_03_000001_pqrsd_esquema_y_solicitud.php'))->up();
        (require database_path('migrations/2026_12_03_000002_pqrsd_anexo_evento_y_acuse.php'))->up();

        $this->assertSame(0, DB::table('pqrsd.solicitud')->count());
    }

    public function test_repetir_el_up_no_destruye_las_solicitudes_guardadas(): void
    {
        // Cualquier entorno que no sea local ni de pruebas conserva las solicitudes: son datos con
        // obligación legal de conservación.
        $this->app['env'] = 'production';
        DB::table('pqrsd.solicitud')->insert([
            'radicado_anio' => 2026, 'radicado_consecutivo' => 9, 'codigo_seguimiento' => 'CCCCC-CCCCC-CCCCC-CCCCC',
            'tipo' => 'queja', 'objeto' => 'conservar', 'aceptacion_condiciones_en' => now(),
            'created_at' => now(), 'updated_at' => now(),
        ]);

        try {
            (require database_path('migrations/2026_12_03_000001_pqrsd_esquema_y_solicitud.php'))->up();
        } finally {
            $this->app['env'] = 'testing';
        }

        $this->assertSame(1, DB::table('pqrsd.solicitud')->where('objeto', 'conservar')->count());
    }

    /**
     * Fuera de local y pruebas, el `down()` tampoco borra: un `migrate:rollback` en producción para
     * deshacer un despliegue no puede llevarse solicitudes que la ley obliga a conservar. El `up()`
     * es idempotente, así que repetirlo después no rompe nada.
     */
    public function test_en_produccion_el_rollback_no_borra_las_solicitudes(): void
    {
        $this->insertarSolicitud('conservar en rollback');
        $this->app['env'] = 'production';

        try {
            (require database_path('migrations/2026_12_03_000002_pqrsd_anexo_evento_y_acuse.php'))->down();
            (require database_path('migrations/2026_12_03_000001_pqrsd_esquema_y_solicitud.php'))->down();
        } finally {
            $this->app['env'] = 'testing';
        }

        $this->assertSame(1, DB::table('pqrsd.solicitud')->where('objeto', 'conservar en rollback')->count());
        $this->assertTrue(Schema::hasTable('pqrsd.anexo'));
    }

    /**
     * Fuera de local y pruebas el rollback no borra, y quien lo ejecuta tiene que saberlo: sin aviso
     * creería que el esquema se fue mientras sus tablas y datos siguen ahí.
     */
    public function test_en_produccion_el_rollback_avisa_que_conserva_los_datos(): void
    {
        $registro = Log::spy();
        $this->app['env'] = 'production';

        try {
            (require database_path('migrations/2026_12_03_000001_pqrsd_esquema_y_solicitud.php'))->down();
            (require database_path('migrations/2026_12_03_000002_pqrsd_anexo_evento_y_acuse.php'))->down();
        } finally {
            $this->app['env'] = 'testing';
        }

        $registro->shouldHaveReceived('warning')->withArgs(
            static fn (string $mensaje): bool => $mensaje === 'pqrsd.rollback_conserva_datos',
        )->twice();
    }
}
