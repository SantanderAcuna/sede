<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use App\Models\Dependencia;
use Database\Seeders\OrganigramaDePruebaSeeder;
use Database\Seeders\SedeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Tests\TestCase;

/**
 * Descripción textual de prueba del organigrama (1.2, H-04).
 *
 * El riesgo no es que el sembrador escriba, sino que **pise** el texto oficial de la Entidad o que
 * llegue a producción. Como `staging` y producción comparten `APP_ENV=production`, el permiso se
 * controla con `datos_de_prueba.permitir` (`SEDE_ENTORNO=staging`), no con el nombre del entorno.
 *
 * Las migraciones ya precargan las dependencias oficiales. El sembrador escribe en la **primera
 * dependencia activa por nombre**; por eso las pruebas deben usar esa misma fila, no una creada
 * aparte, o pasarían sin probar el sembrador.
 */
final class OrganigramaDePruebaSeederTest extends TestCase
{
    use RefreshDatabase;

    private function primeraDependencia(): Dependencia
    {
        return Dependencia::query()
            ->whereNull('retirado_en')
            ->orderBy('nombre')
            ->firstOrFail();
    }

    /**
     * Igual que en el servidor: `db:seed --class=… --force`. Con `$this->seed()` el comando pide
     * confirmación en producción y se detiene sin sembrar ni fallar.
     */
    private function sembrarComoEnElServidor(): void
    {
        Artisan::call('db:seed', ['--class' => OrganigramaDePruebaSeeder::class, '--force' => true]);
    }

    public function test_siembra_la_descripcion_en_la_primera_dependencia(): void
    {
        $dependencia = $this->primeraDependencia();

        $this->seed(OrganigramaDePruebaSeeder::class);

        $this->assertSame(
            OrganigramaDePruebaSeeder::DESCRIPCION,
            $dependencia->refresh()->organigrama_descripcion
        );
    }

    public function test_no_pisa_una_descripcion_existente(): void
    {
        $dependencia = $this->primeraDependencia();
        $dependencia->update(['organigrama_descripcion' => 'Texto oficial de la Entidad.']);

        $this->seed(OrganigramaDePruebaSeeder::class);

        $this->assertSame(
            'Texto oficial de la Entidad.',
            $dependencia->refresh()->organigrama_descripcion
        );
    }

    public function test_es_idempotente_y_no_crea_dependencias(): void
    {
        $dependencia = $this->primeraDependencia();
        $antes = Dependencia::query()->count();

        $this->seed(OrganigramaDePruebaSeeder::class);
        $this->seed(OrganigramaDePruebaSeeder::class);

        $this->assertSame($antes, Dependencia::query()->count());
        $this->assertSame(
            OrganigramaDePruebaSeeder::DESCRIPCION,
            $dependencia->refresh()->organigrama_descripcion
        );
    }

    public function test_se_niega_en_produccion_sin_permiso_expreso(): void
    {
        $dependencia = $this->primeraDependencia();
        $this->app['env'] = 'production';
        config(['datos_de_prueba.permitir' => false]);

        try {
            $this->sembrarComoEnElServidor();
            $this->fail('El sembrador debía negarse en producción sin el permiso expreso.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('PERMITIR_DATOS_DE_PRUEBA', $e->getMessage());
        }

        $this->assertNull($dependencia->refresh()->organigrama_descripcion);
    }

    public function test_corre_en_staging_con_permiso_expreso_aunque_el_entorno_sea_produccion(): void
    {
        $dependencia = $this->primeraDependencia();
        $this->app['env'] = 'production';
        config(['datos_de_prueba.permitir' => true]);

        $this->sembrarComoEnElServidor();

        $this->assertSame(
            OrganigramaDePruebaSeeder::DESCRIPCION,
            $dependencia->refresh()->organigrama_descripcion
        );
    }

    public function test_el_despliegue_a_staging_lo_siembra(): void
    {
        config(['datos_de_prueba.sembrar_en_despliegue' => true]);

        $this->seed(SedeSeeder::class);

        $this->assertSame(
            OrganigramaDePruebaSeeder::DESCRIPCION,
            $this->primeraDependencia()->organigrama_descripcion
        );
    }

    public function test_el_despliegue_normal_no_lo_siembra(): void
    {
        $this->seed(SedeSeeder::class);

        $this->assertNull($this->primeraDependencia()->organigrama_descripcion);
    }
}
