<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\HojaVidaPublicada;
use App\Models\Persona;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SedeSeeder;
use Database\Seeders\ServidoresDePruebaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

/**
 * Servidores, contrato y hoja de vida de prueba para ver la ficha (1.5) y las hojas de vida (1.14).
 *
 * Como con las noticias de prueba, el riesgo que se cierra no es que el sembrador funcione sino que
 * **llegue donde no debe**: la sede no publica datos inventados de personas, y `staging` y producción
 * llevan `APP_ENV=production` los dos, así que el nombre del entorno no los distingue.
 */
final class ServidoresDePruebaSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake((string) config('filesystems.default'));
    }

    private function conUnaDependencia(): void
    {
        $entidad = Entidad::create(['nombre' => 'Alcaldía de prueba', 'sigla' => 'ADP']);
        Dependencia::create(['nombre' => 'Dependencia de prueba', 'entidad_id' => $entidad->id, 'orden' => 0]);
    }

    /**
     * La ficha pública de la persona sembrada: el listado no trae formación ni contrato, el detalle sí.
     *
     * @return array<string, mixed>
     */
    private function fichaDe(string $nombre): array
    {
        /** @var list<array<string, mixed>> $filas */
        $filas = $this->getJson('/api/v1/servidores?per_page=50')->assertOk()->json('data');

        $uuid = null;
        foreach ($filas as $fila) {
            if ($fila['nombres_apellidos'] === $nombre) {
                $uuid = (string) $fila['uuid'];
            }
        }
        $this->assertNotNull($uuid, "«{$nombre}» no aparece en el listado público.");

        /** @var array<string, mixed> $ficha */
        $ficha = $this->getJson("/api/v1/servidores/{$uuid}")->assertOk()->json('data');

        return $ficha;
    }

    /**
     * Igual que en el servidor: `db:seed --class=… --force`. Con `$this->seed()` el comando pide
     * confirmación en producción y se detiene sin sembrar ni fallar.
     */
    private function sembrarComoEnElServidor(): void
    {
        Artisan::call('db:seed', ['--class' => ServidoresDePruebaSeeder::class, '--force' => true]);
    }

    public function test_siembra_un_servidor_con_formacion_y_experiencia_publicadas(): void
    {
        $this->conUnaDependencia();
        $this->seed(ServidoresDePruebaSeeder::class);

        $ficha = $this->fichaDe('Persona de prueba 01 (ficticia)');

        $this->assertCount(2, $ficha['formaciones']);
        $this->assertCount(2, $ficha['experiencias']);
        $this->assertNull($ficha['contrato']);
        // La experiencia actual no tiene fecha de fin: la ficha la muestra como «Actual».
        $this->assertContains(null, array_column($ficha['experiencias'], 'hasta'));
    }

    public function test_siembra_un_contratista_con_contrato_publicado(): void
    {
        $this->conUnaDependencia();
        $this->seed(ServidoresDePruebaSeeder::class);

        $ficha = $this->fichaDe('Persona de prueba 02 (ficticia)');

        $this->assertNotNull($ficha['contrato']);
        $this->assertStringContainsString('ficticio', $ficha['contrato']['objeto']);
    }

    public function test_siembra_una_hoja_de_vida_publicada(): void
    {
        $this->conUnaDependencia();
        $this->seed(ServidoresDePruebaSeeder::class);

        $hojas = $this->getJson('/api/v1/hojas-vida?per_page=50')->assertOk()->json('data');

        $this->assertCount(1, $hojas);
        $this->assertSame('Persona de prueba 03 (ficticia)', $hojas[0]['aspirante']);
    }

    public function test_cada_persona_dice_que_es_ficticia_y_no_lleva_documento(): void
    {
        $this->conUnaDependencia();
        $this->seed(ServidoresDePruebaSeeder::class);

        $personas = Persona::query()->get();

        $this->assertCount(3, $personas);
        foreach ($personas as $persona) {
            $this->assertStringContainsString('ficticia', $persona->nombres_apellidos);
            $this->assertNull($persona->getRawOriginal('documento_hash'));
        }
    }

    public function test_es_idempotente(): void
    {
        $this->conUnaDependencia();
        $this->seed(ServidoresDePruebaSeeder::class);
        $this->seed(ServidoresDePruebaSeeder::class);

        $this->assertSame(3, Persona::query()->count());
        $this->assertSame(1, HojaVidaPublicada::query()->count());
    }

    public function test_se_niega_en_produccion_sin_permiso_expreso(): void
    {
        $this->conUnaDependencia();
        $this->app['env'] = 'production';
        config(['datos_de_prueba.permitir' => false]);

        try {
            $this->sembrarComoEnElServidor();
            $this->fail('El sembrador debía negarse en producción sin el permiso expreso.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('PERMITIR_DATOS_DE_PRUEBA', $e->getMessage());
        }

        $this->assertSame(0, Persona::query()->count());
    }

    public function test_corre_en_staging_con_permiso_expreso_aunque_el_entorno_sea_produccion(): void
    {
        $this->conUnaDependencia();
        $this->app['env'] = 'production';
        config(['datos_de_prueba.permitir' => true]);

        $this->sembrarComoEnElServidor();

        $this->assertSame(3, Persona::query()->count());
    }

    public function test_el_despliegue_no_los_siembra(): void
    {
        $this->seed(SedeSeeder::class);

        $this->assertSame(0, Persona::query()->where('nombres_apellidos', 'like', '%(ficticia)')->count());
    }

    public function test_el_despliegue_a_staging_los_siembra(): void
    {
        config(['datos_de_prueba.sembrar_en_despliegue' => true]);

        $this->seed(SedeSeeder::class);

        $this->assertSame(3, Persona::query()->where('nombres_apellidos', 'like', '%(ficticia)')->count());
    }

    public function test_el_despliegue_a_staging_no_se_detiene_si_el_sembrador_de_prueba_falla(): void
    {
        config(['datos_de_prueba.sembrar_en_despliegue' => true]);
        // Sin este nivel educativo el sembrador de prueba se niega con una RuntimeException.
        DB::table('ref.niveles_educativos')->where('codigo', 'profesional')->delete();

        $this->seed(SedeSeeder::class);

        $this->assertGreaterThan(0, Dependencia::query()->count(), 'El despliegue institucional debía completarse.');
        $this->assertSame(0, Persona::query()->where('nombres_apellidos', 'like', '%(ficticia)')->count(), 'No debía quedar nada a medias.');
    }

    /**
     * @return array<string, array{0: string, 1: bool, 2: bool}>
     */
    public static function entornos(): array
    {
        return [
            'staging siembra y permite' => ['staging', true, true],
            'producción ni siembra ni permite' => ['produccion', false, false],
            'sin nombre de entorno no siembra' => ['', false, false],
            'un nombre desconocido no siembra' => ['pruebas', false, false],
        ];
    }

    #[DataProvider('entornos')]
    public function test_la_configuracion_solo_habilita_los_datos_de_prueba_en_staging(string $entorno, bool $siembra, bool $permite): void
    {
        putenv($entorno === '' ? 'SEDE_ENTORNO' : "SEDE_ENTORNO={$entorno}");
        putenv('PERMITIR_DATOS_DE_PRUEBA');

        try {
            /** @var array{permitir: bool, sembrar_en_despliegue: bool} $config */
            $config = require config_path('datos_de_prueba.php');
        } finally {
            putenv('SEDE_ENTORNO');
        }

        $this->assertSame($siembra, $config['sembrar_en_despliegue']);
        $this->assertSame($permite, $config['permitir']);
    }

    public function test_el_sembrador_por_defecto_no_los_siembra_fuera_de_local(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Persona::query()->where('nombres_apellidos', 'like', '%(ficticia)')->count());
    }

    public function test_el_sembrador_por_defecto_si_los_siembra_en_local(): void
    {
        $this->app['env'] = 'local';

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, Persona::query()->where('nombres_apellidos', 'like', '%(ficticia)')->count());
    }
}
