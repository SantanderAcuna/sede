<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.4a · La migración de las vistas de lectura pública sube, baja y vuelve a subir.
 *
 * Regla de migraciones del proyecto: toda migración es reversible y se verifica `up` → `down` → `up`. Baja deja las vistas del
 * paquete como estaban; sube las rehace. Todo ocurre dentro de la transacción de la prueba.
 */
final class VistasDeLecturaPublicaMigracionTest extends TestCase
{
    use RefreshDatabase;

    /** Solo esta migración: las que vengan después no deben deshacerse con ella. */
    private const MIGRACION = 'database/migrations/2026_12_11_000002_cms_vistas_de_lectura_publica.php';

    private const NUEVAS = ['v_ruta_publica', 'v_avisos_vigentes', 'v_redirecciones_activas'];

    private function existe(string $vista): bool
    {
        return DB::selectOne("SELECT to_regclass('cms.{$vista}') IS NOT NULL AS existe")->existe === true;
    }

    private function definicionDeBloques(): string
    {
        return (string) DB::selectOne("SELECT pg_get_viewdef('cms.v_bloques_publicados'::regclass) AS definicion")->definicion;
    }

    public function test_sube_baja_y_vuelve_a_subir(): void
    {
        foreach (self::NUEVAS as $vista) {
            $this->assertTrue($this->existe($vista), $vista);
        }
        $this->assertStringContainsString('medio_uuid', $this->definicionDeBloques());
        $this->assertStringNotContainsString('texto_plano', $this->definicionDeBloques());

        Artisan::call('migrate:rollback', ['--path' => self::MIGRACION, '--force' => true]);
        foreach (self::NUEVAS as $vista) {
            $this->assertFalse($this->existe($vista), $vista);
        }
        $this->assertStringContainsString('texto_plano', $this->definicionDeBloques());

        Artisan::call('migrate', ['--force' => true]);
        foreach (self::NUEVAS as $vista) {
            $this->assertTrue($this->existe($vista), $vista);
        }
        $this->assertStringContainsString('medio_uuid', $this->definicionDeBloques());
    }

    public function test_el_rol_de_lectura_lee_las_vistas_nuevas_y_ninguna_tabla(): void
    {
        $rol = DB::selectOne("SELECT 1 AS existe FROM pg_roles WHERE rolname = 'sede_lectura'");
        if ($rol === null) {
            $this->markTestSkipped('El rol sede_lectura no existe en esta base.');
        }

        foreach (self::NUEVAS as $vista) {
            $this->assertTrue(
                DB::selectOne("SELECT has_table_privilege('sede_lectura', 'cms.{$vista}', 'SELECT') AS puede")->puede === true,
                "sede_lectura debe leer cms.{$vista}",
            );
        }
        $this->assertFalse(DB::selectOne("SELECT has_table_privilege('sede_lectura', 'cms.aviso_sitio', 'SELECT') AS puede")->puede === true);
        $this->assertFalse(DB::selectOne("SELECT has_table_privilege('sede_lectura', 'cms.redireccion', 'SELECT') AS puede")->puede === true);
    }
}
