<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Support\RolesBaseDeDatos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.8 · La vista de rutas retiradas sube, baja y vuelve a subir, y el rol de lectura puede consultarla: sin ese permiso
 * la lectura pública fallaría solo en los entornos desplegados.
 */
final class RutasRetiradasMigracionTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRACION = 'database/migrations/2026_12_16_000001_cms_vista_rutas_retiradas.php';

    private function existe(): bool
    {
        return DB::selectOne("SELECT to_regclass('cms.v_ruta_retirada') IS NOT NULL AS existe")->existe === true;
    }

    public function test_sube_baja_y_vuelve_a_subir(): void
    {
        $this->assertTrue($this->existe());

        Artisan::call('migrate:rollback', ['--path' => self::MIGRACION, '--force' => true]);
        $this->assertFalse($this->existe());

        Artisan::call('migrate', ['--force' => true]);
        $this->assertTrue($this->existe());
    }

    public function test_el_rol_de_lectura_conserva_el_permiso_tras_aplicar_los_roles(): void
    {
        if (DB::selectOne("SELECT 1 AS existe FROM pg_roles WHERE rolname = 'sede_lectura'") === null) {
            $this->markTestSkipped('El rol sede_lectura no existe en esta base.');
        }

        RolesBaseDeDatos::aplicar();

        $this->assertTrue(DB::selectOne("SELECT has_table_privilege('sede_lectura', 'cms.v_ruta_retirada', 'SELECT') AS puede")->puede === true);
    }
}
