<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.8 · La migración del bloque de tabla sube, baja y vuelve a subir.
 *
 * Bajar quita las tablas, el tipo del catálogo y la rama de la vista pública; subir lo repone. Todo ocurre dentro de la
 * transacción de la prueba.
 */
final class BloqueTablaMigracionTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRACION = 'database/migrations/2026_12_15_000001_cms_bloque_tabla.php';

    private function assertPresente(bool $presente): void
    {
        $existe = DB::selectOne("SELECT to_regclass('cms.bloque_tabla') IS NOT NULL AS existe")->existe;
        $vista = (string) DB::selectOne("SELECT pg_get_viewdef('cms.v_bloques_publicados'::regclass) AS definicion")->definicion;

        $this->assertSame($presente, $existe === true);
        $this->assertSame($presente, str_contains($vista, 'bloque_tabla'));
        $this->assertSame($presente, DB::table('cms.tipo_bloque')->where('codigo', 'tabla')->exists());
    }

    public function test_sube_baja_y_vuelve_a_subir(): void
    {
        $this->assertPresente(true);

        Artisan::call('migrate:rollback', ['--path' => self::MIGRACION, '--force' => true]);
        $this->assertPresente(false);

        Artisan::call('migrate', ['--force' => true]);
        $this->assertPresente(true);
    }
}
