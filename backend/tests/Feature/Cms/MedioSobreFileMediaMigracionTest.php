<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\FileMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.3b · La migración que apoya `cms.medio` en `file_media` sube, baja y vuelve a subir sin perder nada.
 *
 * Regla de migraciones del proyecto: toda migración es reversible y se verifica `up` → `down` → `up`. Se hace dentro de la
 * transacción de la prueba, así que el esquema queda como estaba al terminar.
 */
final class MedioSobreFileMediaMigracionTest extends TestCase
{
    use ConSitioDePrueba;
    use RefreshDatabase;

    /** Solo esta migración: las que vengan después no deben deshacerse con ella. */
    private const MIGRACION = 'database/migrations/2026_12_11_000001_cms_medio_sobre_file_media.php';

    /**
     * @return list<string>
     */
    private function columnasDeMedio(): array
    {
        $columnas = [];
        foreach (DB::select("SELECT column_name FROM information_schema.columns WHERE table_schema = 'cms' AND table_name = 'medio'") as $fila) {
            $columnas[] = (string) ((array) $fila)['column_name'];
        }

        return $columnas;
    }

    public function test_sube_baja_y_vuelve_a_subir_conservando_la_ficha_y_el_archivo(): void
    {
        $this->assertContains('file_media_uuid', $this->columnasDeMedio());
        $this->assertNotContains('ruta', $this->columnasDeMedio());

        $this->prepararElCms();
        $archivo = FileMedia::factory()->create(['mime_type' => 'image/png', 'size' => 4096, 'path' => 'file_media/prueba/foto.png']);
        DB::insert(
            "INSERT INTO cms.medio (sitio_id, tipo_medio_id, nombre, file_media_uuid, alt_defecto) VALUES (?, (SELECT id FROM cms.tipo_medio WHERE codigo = 'imagen'), 'Foto', ?, 'Descripción')",
            [$this->sitio->id, $archivo->uuid],
        );

        // Esta migración se deshace sola, con las posteriores aplicadas: una vista nueva que lee `file_media_uuid` (variantes públicas, A-3) se
        // quita antes, como lo haría la bajada en orden. La prueba corre dentro de una transacción, así que la vista vuelve sola al terminar.
        DB::unprepared('DROP VIEW IF EXISTS cms.v_medio_variante_publica');
        Artisan::call('migrate:rollback', ['--path' => self::MIGRACION, '--force' => true]);
        $this->assertContains('ruta', $this->columnasDeMedio());
        $this->assertNotContains('file_media_uuid', $this->columnasDeMedio());
        $bajada = (array) DB::selectOne("SELECT ruta, mime, bytes, hash_sha256, alt_defecto FROM cms.medio WHERE nombre = 'Foto'");
        $this->assertSame('file_media/prueba/foto.png', $bajada['ruta']);
        $this->assertSame('image/png', $bajada['mime']);
        $this->assertSame(4096, (int) $bajada['bytes']);
        $this->assertSame($archivo->hash_sha256, $bajada['hash_sha256']);

        Artisan::call('migrate', ['--force' => true]);
        $this->assertContains('file_media_uuid', $this->columnasDeMedio());
        $this->assertNotContains('ruta', $this->columnasDeMedio());
        $this->assertSame(1, (int) ((array) DB::selectOne("SELECT count(*) AS n FROM cms.v_medio_publico WHERE nombre = 'Foto' AND mime = 'image/png'"))['n']);
        $this->assertSame($archivo->uuid, (string) ((array) DB::selectOne("SELECT file_media_uuid FROM cms.medio WHERE nombre = 'Foto'"))['file_media_uuid']);
    }
}
