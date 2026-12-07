<?php

declare(strict_types=1);

namespace Tests\Feature\Esquema;

use App\Enums\TipoDependencia;
use App\Models\Dependencia;
use App\Models\Entidad;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * La ficha completa de una dependencia: tipo, misión, visión, secciones, perfil del responsable y fuente.
 *
 * Lo que se protege no es solo que existan las columnas, sino la regla que las acompaña: el nombre
 * ya no es único en toda la tabla sino dentro de su entidad y su padre, porque el organigrama
 * oficial repite nombres («Oficina de Apoyo a la Gestión» cuelga de tres secretarías) y obligaba a
 * inventar sufijos como «(Secretaría de Salud)».
 */
final class DependenciaFichaEsquemaTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRACION = 'database/migrations/2026_12_05_000001_dependencia_ficha_completa.php';

    private const COLUMNAS_NUEVAS = ['tipo', 'mision', 'vision', 'secciones', 'responsable_perfil', 'fuente_url'];

    private Entidad $entidad;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entidad = Entidad::create(['nombre' => 'Alcaldía Distrital']);
    }

    /** @param array<string, mixed> $datos */
    private function dependencia(string $nombre, array $datos = []): Dependencia
    {
        return Dependencia::create(['nombre' => $nombre, 'entidad_id' => $this->entidad->id, 'orden' => 0, ...$datos]);
    }

    public function test_la_tabla_tiene_las_columnas_de_la_ficha(): void
    {
        $this->assertTrue(Schema::hasColumns('ent.dependencia', self::COLUMNAS_NUEVAS));
    }

    public function test_un_mismo_nombre_oficial_puede_colgar_de_padres_distintos(): void
    {
        $cultura = $this->dependencia('Secretaría de Cultura');
        $salud = $this->dependencia('Secretaría de Salud');

        $a = $this->dependencia('Oficina de Apoyo a la Gestión', ['dependencia_padre_id' => $cultura->id]);
        $b = $this->dependencia('Oficina de Apoyo a la Gestión', ['dependencia_padre_id' => $salud->id]);

        $this->assertNotSame($a->id, $b->id);
        $this->assertSame(2, Dependencia::query()->where('nombre', 'Oficina de Apoyo a la Gestión')->count());
    }

    public function test_el_nombre_no_se_repite_bajo_el_mismo_padre(): void
    {
        $cultura = $this->dependencia('Secretaría de Cultura');
        $this->dependencia('Dirección de Arte y Patrimonio', ['dependencia_padre_id' => $cultura->id]);

        $this->expectException(QueryException::class);

        $this->dependencia('Dirección de Arte y Patrimonio', ['dependencia_padre_id' => $cultura->id]);
    }

    public function test_el_nombre_no_se_repite_entre_dependencias_de_primer_nivel(): void
    {
        // Sin padre, `NULL` no cuenta como igual en un índice único corriente: hay que cubrirlo aparte.
        $this->dependencia('Despacho');

        $this->expectException(QueryException::class);

        $this->dependencia('Despacho');
    }

    public function test_una_dependencia_retirada_no_bloquea_su_nombre(): void
    {
        $retirada = $this->dependencia('Alcaldía Local 1');
        $retirada->update(['retirado_en' => now(), 'motivo_retiro' => 'No figura en la estructura oficial.']);

        $nueva = $this->dependencia('Alcaldía Local 1');

        $this->assertNotSame($retirada->id, $nueva->id);
    }

    public function test_guarda_tipo_secciones_y_perfil_con_su_forma(): void
    {
        $secciones = [['titulo' => 'Información de interés', 'parrafos' => ['Texto uno.']]];
        $perfil = ['formacion' => ['Abogada.'], 'experiencia' => ['Sector público.']];
        $creada = $this->dependencia('Secretaría de Gobierno', [
            'tipo' => TipoDependencia::SECRETARIA,
            'mision' => 'Direccionar y coordinar el sector.',
            'secciones' => $secciones,
            'responsable_perfil' => $perfil,
            'fuente_url' => 'https://www.santamarta.gov.co/secretaria-de-gobierno',
        ]);

        $dependencia = Dependencia::query()->findOrFail($creada->id);

        $this->assertSame(TipoDependencia::SECRETARIA, $dependencia->tipo);
        $this->assertSame($secciones, $dependencia->secciones);
        $this->assertSame($perfil, $dependencia->responsable_perfil);
    }

    public function test_la_base_rechaza_un_tipo_fuera_del_vocabulario(): void
    {
        // El enum valida en la aplicación; el CHECK protege lo que llega por otra vía (seeder, SQL).
        $this->expectException(QueryException::class);

        DB::table('ent.dependencia')->insert([
            'nombre' => 'Dependencia con tipo inventado',
            'entidad_id' => $this->entidad->id,
            'orden' => 0,
            'tipo' => 'ministerio',
        ]);
    }

    public function test_la_migracion_es_reversible_y_conserva_las_filas(): void
    {
        $padre = $this->dependencia('Secretaría de Cultura');
        $hija = $this->dependencia('Oficina de Apoyo a la Gestión', ['dependencia_padre_id' => $padre->id]);
        $idsAntes = Dependencia::query()->orderBy('id')->pluck('id')->all();

        $migracion = require base_path(self::MIGRACION);
        $migracion->down();

        $this->assertFalse(Schema::hasColumn('ent.dependencia', 'tipo'));
        $this->assertSame($idsAntes, Dependencia::query()->orderBy('id')->pluck('id')->all(), 'El down no puede perder filas.');

        $migracion->up();

        $this->assertTrue(Schema::hasColumns('ent.dependencia', self::COLUMNAS_NUEVAS));
        $this->assertSame($padre->id, Dependencia::query()->findOrFail($hija->id)->dependencia_padre_id);
    }

    public function test_el_down_falla_sin_tocar_nada_cuando_hay_nombres_repetidos(): void
    {
        // Volver a la unicidad global obligaría a renombrar nombres oficiales. Igual que las demás
        // migraciones del proyecto, el down se niega, lista los repetidos y no cambia ningún dato.
        $cultura = $this->dependencia('Secretaría de Cultura');
        $salud = $this->dependencia('Secretaría de Salud');
        $this->dependencia('Oficina de Apoyo a la Gestión', ['dependencia_padre_id' => $cultura->id]);
        $this->dependencia('Oficina de Apoyo a la Gestión', ['dependencia_padre_id' => $salud->id]);
        $nombresAntes = Dependencia::query()->orderBy('id')->pluck('nombre')->all();

        $migracion = require base_path(self::MIGRACION);

        $error = null;
        try {
            $migracion->down();
        } catch (RuntimeException $capturado) {
            $error = $capturado;
        }

        $this->assertNotNull($error, 'El down debía negarse con nombres repetidos.');
        $this->assertStringContainsString('Oficina de Apoyo a la Gestión', $error->getMessage());

        $this->assertTrue(Schema::hasColumns('ent.dependencia', self::COLUMNAS_NUEVAS), 'El down no debe quitar columnas.');
        $this->assertSame($nombresAntes, Dependencia::query()->orderBy('id')->pluck('nombre')->all(), 'El down no debe renombrar.');
    }
}
