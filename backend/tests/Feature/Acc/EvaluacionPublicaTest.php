<?php

declare(strict_types=1);

namespace Tests\Feature\Acc;

use Database\Seeders\EntidadSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.8 · Lo que la sede publica de la evaluación de accesibilidad.
 *
 * La ciudadanía ve el estado de cada criterio y el certificado vigente, nunca a la persona que evaluó ni un hallazgo sin
 * revisar. Un criterio que nadie ha evaluado no se declara cumplido. Lo publicado no se borra: se retira.
 */
final class EvaluacionPublicaTest extends TestCase
{
    use RefreshDatabase;

    private const RUTA = '/api/v1/accesibilidad/evaluacion';

    private const MIGRACION = 'database/migrations/2026_12_18_000001_acc_evaluacion_y_certificado.php';

    private function criterioId(string $codigo): int
    {
        return (int) DB::table('acc.criterio')->where('codigo', $codigo)->value('id');
    }

    /** @param  array<string, mixed>  $campos */
    private function evaluar(string $codigo, array $campos = []): int
    {
        return DB::table('acc.evaluacion')->insertGetId($campos + [
            'criterio_id' => $this->criterioId($codigo),
            'url_evaluada' => 'https://ejemplo.test/',
            'cumple' => true,
            'nivel_conformidad' => 'AA',
            'herramienta' => 'axe-core 4.10',
            'hallazgo' => 'Texto interno que no se publica',
            'evaluado_en' => '2026-12-01',
        ]);
    }

    /** @param  array<string, mixed>  $campos */
    private function certificar(array $campos = []): int
    {
        $this->seed(EntidadSeeder::class);

        return DB::table('acc.certificado')->insertGetId($campos + [
            'entidad_id' => (int) DB::table('ent.entidad')->value('id'),
            'version' => 1,
            'emisor_nombre' => 'Representante de prueba',
            'emisor_cargo' => 'Representante legal',
            'fecha_emision' => '2026-12-02',
            'nivel_wcag' => 'AA',
            'url_certificado' => 'https://ejemplo.test/certificado.pdf',
            'fecha_publicacion' => now(),
        ]);
    }

    public function test_los_32_criterios_nacen_sin_evaluar_y_no_se_declara_cumplimiento(): void
    {
        $datos = $this->getJson(self::RUTA)->assertOk()->json('data');

        $this->assertCount(32, $datos['criterios']);
        $this->assertSame(['CC1', 'CC2'], array_column(array_slice($datos['criterios'], 0, 2), 'codigo'));
        $this->assertSame('CC32', $datos['criterios'][31]['codigo']);
        $this->assertSame(['sin_evaluar'], array_values(array_unique(array_column($datos['criterios'], 'estado'))));
        $this->assertSame(['total' => 32, 'evaluados' => 0, 'cumplen' => 0, 'no_cumplen' => 0, 'ultima_evaluacion' => null], $datos['resumen']);
        $this->assertNull($datos['certificado']);
    }

    public function test_muestra_la_ultima_evaluacion_vigente_de_cada_criterio(): void
    {
        $this->evaluar('CC1', ['evaluado_en' => '2026-11-01', 'cumple' => false, 'nivel_conformidad' => 'no_cumple']);
        $this->evaluar('CC1', ['evaluado_en' => '2026-12-01']);
        $this->evaluar('CC1', ['evaluado_en' => '2026-12-05', 'cumple' => false, 'nivel_conformidad' => 'no_cumple', 'retirado_en' => now(), 'motivo_retiro' => 'Error de captura']);
        $this->evaluar('CC2', ['cumple' => false, 'nivel_conformidad' => 'no_cumple', 'evaluado_en' => '2026-12-03']);

        $datos = $this->getJson(self::RUTA)->assertOk()->json('data');

        $cc1 = $datos['criterios'][0];
        $this->assertSame('cumple', $cc1['estado']);
        $this->assertSame('2026-12-01', $cc1['evaluado_en']);
        $this->assertSame('no_cumple', $datos['criterios'][1]['estado']);
        $this->assertSame(['total' => 32, 'evaluados' => 2, 'cumplen' => 1, 'no_cumplen' => 1, 'ultima_evaluacion' => '2026-12-03'], $datos['resumen']);
    }

    public function test_no_publica_a_la_persona_que_evaluo_ni_el_hallazgo(): void
    {
        $this->evaluar('CC1');

        $cuerpo = (string) $this->getJson(self::RUTA)->assertOk()->getContent();

        $this->assertStringNotContainsString('evaluado_por', $cuerpo);
        $this->assertStringNotContainsString('hallazgo', $cuerpo);
        $this->assertStringNotContainsString('Texto interno', $cuerpo);
    }

    public function test_solo_publica_el_certificado_publicado_sin_retirar_y_vigente(): void
    {
        $this->certificar(['version' => 1, 'fecha_publicacion' => null]);
        $this->certificar(['version' => 2, 'retirado_en' => now(), 'motivo_retiro' => 'Reemplazado']);
        $this->certificar(['version' => 3, 'vigencia_hasta' => '2020-01-01']);
        $this->assertNull($this->getJson(self::RUTA)->json('data.certificado'));

        $this->certificar(['version' => 4, 'vigencia_hasta' => '2999-12-31']);
        $this->certificar(['version' => 5]);

        $certificado = $this->getJson(self::RUTA)->assertOk()->json('data.certificado');
        $this->assertSame(5, $certificado['version']);
        $this->assertSame('Representante legal', $certificado['emisor_cargo']);
    }

    public function test_el_porcentaje_del_certificado_sale_como_numero(): void
    {
        $this->certificar(['porcentaje_cumplimiento' => '98.50']);

        $this->assertSame(98.5, $this->getJson(self::RUTA)->json('data.certificado.porcentaje_cumplimiento'));
    }

    public function test_la_migracion_se_niega_a_borrar_lo_publicado(): void
    {
        $this->evaluar('CC1');
        $migracion = require base_path(self::MIGRACION);

        foreach (['up', 'down'] as $sentido) {
            try {
                DB::transaction(static fn () => $migracion->{$sentido}());
                $this->fail("{$sentido}() borró evaluaciones publicadas.");
            } catch (QueryException $fallo) {
                $this->assertStringContainsString('no se borran', $fallo->getMessage());
            }
        }
        $this->assertSame(1, (int) DB::table('acc.evaluacion')->count());
    }

    public function test_lo_publicado_no_se_borra(): void
    {
        $evaluacion = $this->evaluar('CC1');
        $certificado = $this->certificar();

        foreach (['acc.evaluacion' => $evaluacion, 'acc.certificado' => $certificado] as $tabla => $id) {
            try {
                DB::transaction(static fn (): int => DB::table($tabla)->where('id', $id)->delete());
                $this->fail("{$tabla} permitió borrar.");
            } catch (QueryException $fallo) {
                $this->assertStringContainsString('La información publicada no se elimina', $fallo->getMessage());
            }
        }
    }

    public function test_un_retiro_lleva_su_motivo(): void
    {
        $this->expectException(QueryException::class);

        $this->evaluar('CC1', ['retirado_en' => now()]);
    }

    public function test_el_rol_de_lectura_lee_las_vistas_y_ninguna_tabla(): void
    {
        if (DB::selectOne("SELECT 1 AS existe FROM pg_roles WHERE rolname = 'sede_lectura'") === null) {
            $this->markTestSkipped('El rol sede_lectura no existe en esta base.');
        }

        foreach (['v_criterio_estado_publico', 'v_certificado_vigente'] as $vista) {
            $this->assertTrue(DB::selectOne("SELECT has_table_privilege('sede_lectura', 'acc.{$vista}', 'SELECT') AS puede")->puede === true, $vista);
        }
        foreach (['criterio', 'evaluacion', 'certificado'] as $tabla) {
            $this->assertFalse(DB::selectOne("SELECT has_table_privilege('sede_lectura', 'acc.{$tabla}', 'SELECT') AS puede")->puede === true, $tabla);
        }
    }

    public function test_sube_baja_y_vuelve_a_subir(): void
    {
        $this->assertSame(32, (int) DB::table('acc.criterio')->count());

        Artisan::call('migrate:rollback', ['--path' => self::MIGRACION, '--force' => true]);
        $this->assertTrue(DB::selectOne("SELECT to_regnamespace('acc') IS NULL AS ausente")->ausente);

        Artisan::call('migrate', ['--force' => true]);
        $this->assertSame(32, (int) DB::table('acc.criterio')->count());
    }
}
