<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.4b · Las vistas que entregan el uuid de la imagen suben, bajan y vuelven a subir.
 *
 * Baja deja las vistas como estaban antes de F7.4b (sin las columnas nuevas y con el privilegio del rol de lectura);
 * sube las rehace. Todo ocurre dentro de la transacción de la prueba.
 */
final class VistasConImagenPorUuidMigracionTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRACION = 'database/migrations/2026_12_11_000003_cms_vistas_con_imagen_por_uuid.php';

    private function tieneColumna(string $vista, string $columna): bool
    {
        return DB::selectOne(
            'SELECT count(*) > 0 AS existe FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?',
            ['cms', $vista, $columna],
        )->existe === true;
    }

    private function lecturaPuede(string $vista): bool
    {
        if (DB::selectOne("SELECT 1 AS existe FROM pg_roles WHERE rolname = 'sede_lectura'") === null) {
            return true;
        }

        return DB::selectOne("SELECT has_table_privilege('sede_lectura', 'cms.{$vista}', 'SELECT') AS puede")->puede === true;
    }

    public function test_sube_baja_y_vuelve_a_subir(): void
    {
        $this->assertTrue($this->tieneColumna('v_medio_publico', 'archivo_uuid'));
        $this->assertTrue($this->tieneColumna('v_noticias_publicadas', 'imagen_medio_uuid'));

        Artisan::call('migrate:rollback', ['--path' => self::MIGRACION, '--force' => true]);
        $this->assertFalse($this->tieneColumna('v_medio_publico', 'archivo_uuid'));
        $this->assertFalse($this->tieneColumna('v_noticias_publicadas', 'imagen_medio_uuid'));
        $this->assertTrue($this->lecturaPuede('v_medio_publico'));
        $this->assertTrue($this->lecturaPuede('v_noticias_publicadas'));

        Artisan::call('migrate', ['--force' => true]);
        $this->assertTrue($this->tieneColumna('v_medio_publico', 'archivo_uuid'));
        $this->assertTrue($this->tieneColumna('v_noticias_publicadas', 'imagen_medio_uuid'));
        $this->assertTrue($this->lecturaPuede('v_medio_publico'));
        $this->assertTrue($this->lecturaPuede('v_noticias_publicadas'));
    }
}
