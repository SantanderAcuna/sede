<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Entidad;
use Database\Seeders\EntidadSeeder;
use Database\Seeders\EstructuraOrganizacionalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Estructura real de la Alcaldía de Santa Marta, sembrada desde las fuentes oficiales.
 *
 * Fuentes: /gabinete, /dependencias y /organigrama de santamarta.gov.co (ver
 * `database/seeders/data/estructura_organizacional.json`, sección `procedencia`). El sitio
 * no guarda estos datos en su código: los lee de la API, y la API de esta tabla. Por eso la
 * siembra corre en cada despliegue sin pisar lo que la Entidad corrija desde el panel.
 */
final class EstructuraOrganizacionalSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // La migración de trámites deja las 13 dependencias cortas del SUIT; la Alcaldía la siembra EntidadSeeder.
        $this->seed(EntidadSeeder::class);
    }

    public function test_siembra_la_jerarquia_del_organigrama_oficial(): void
    {
        $this->seed(EstructuraOrganizacionalSeeder::class);

        $despacho = Dependencia::query()->where('nombre', 'Despacho del Alcalde')->firstOrFail();
        $hacienda = Dependencia::query()->where('nombre', 'Secretaría de Hacienda')->firstOrFail();
        $tesoreria = Dependencia::query()->where('nombre', 'Dirección de Tesorería')->firstOrFail();

        // Despacho → Secretaría de Hacienda → Dirección de Tesorería, como en el SVG oficial.
        $this->assertNull($despacho->dependencia_padre_id);
        $this->assertSame($despacho->id, $hacienda->dependencia_padre_id);
        $this->assertSame($hacienda->id, $tesoreria->dependencia_padre_id);
        $this->assertSame(3, $tesoreria->nivel_jerarquia);
        $this->assertNotNull($tesoreria->fecha_publicacion, 'Una dependencia sembrada sin publicar no se vería en el sitio.');
    }

    public function test_siembra_responsable_correo_telefono_y_funciones(): void
    {
        $this->seed(EstructuraOrganizacionalSeeder::class);

        $general = Dependencia::query()->where('nombre', 'Secretaría General')->firstOrFail();

        $this->assertSame('Gabriel Enrique Vicioso Jiménez', $general->responsable_nombre);
        $this->assertSame('Secretario General', $general->responsable_cargo);
        $this->assertSame('secretariageneral@santamarta.gov.co', $general->correo);
        $this->assertNotSame('', (string) $general->funciones);

        // El teléfono viaja como contacto tipado de la dependencia, con el indicativo aparte.
        $telefono = Contacto::query()->where('dependencia_id', $general->id)->firstOrFail();
        $this->assertSame('605 435 1719', $telefono->valor);
        $this->assertSame('+57', $telefono->prefijo_pais);
    }

    public function test_no_siembra_el_texto_de_relleno_de_la_fuente(): void
    {
        // La página de la Secretaría de Hacienda en santamarta.gov.co trae «lorem ipsum» en sus funciones.
        $this->seed(EstructuraOrganizacionalSeeder::class);

        $hacienda = Dependencia::query()->where('nombre', 'Secretaría de Hacienda')->firstOrFail();

        $this->assertNull($hacienda->funciones);
        $this->assertDoesNotMatchRegularExpression('/lorem|consectetur/i', (string) Dependencia::query()->pluck('funciones')->implode(' '));
    }

    public function test_conserva_el_id_de_las_dependencias_que_ya_tienen_tramites(): void
    {
        // Los trámites apuntan a la fila por id: renombrarla no puede desligarlos.
        $idHacienda = Dependencia::query()->where('nombre', 'Hacienda')->value('id');

        $this->seed(EstructuraOrganizacionalSeeder::class);

        $this->assertSame('Secretaría de Hacienda', Dependencia::query()->whereKey($idHacienda)->value('nombre'));
        $this->assertFalse(Dependencia::query()->where('nombre', 'Hacienda')->exists());
    }

    public function test_los_institutos_y_empresas_son_entidades_adscritas_y_no_dependencias_de_la_alcaldia(): void
    {
        $idInred = Dependencia::query()->where('nombre', 'INRED')->value('id');

        $this->seed(EstructuraOrganizacionalSeeder::class);

        $alcaldia = Entidad::query()->raiz()->firstOrFail();
        $inred = Entidad::query()->where('sigla', 'INRED')->firstOrFail();

        $this->assertSame($alcaldia->id, $inred->entidad_padre_id);
        $this->assertSame(6, Entidad::query()->where('entidad_padre_id', $alcaldia->id)->count());
        // La fila INRED conserva su id y pasa a la entidad INRED (decisión del 2026-11-29).
        $this->assertSame($inred->id, Dependencia::query()->whereKey($idInred)->value('entidad_id'));
        $this->assertSame('Hideraldo Altair Espinosa Viloria', Dependencia::query()->whereKey($idInred)->value('responsable_nombre'));

        // La API pública de la Alcaldía ya no la lista entre sus dependencias.
        /** @var list<array{nombre: string}> $publicas */
        $publicas = $this->getJson('/api/v1/entidad')->json('data.dependencias');
        $nombres = array_column($publicas, 'nombre');
        $this->assertNotContains('INRED', $nombres);
        $this->assertContains('Secretaría de Hacienda', $nombres);
    }

    public function test_no_pisa_lo_que_la_entidad_corrigio_desde_el_panel(): void
    {
        $this->seed(EstructuraOrganizacionalSeeder::class);
        Dependencia::query()->where('nombre', 'Secretaría General')->update([
            'responsable_nombre' => 'Nombre corregido en el panel',
            'correo' => 'corregido@santamarta.gov.co',
        ]);

        // El despliegue vuelve a sembrar.
        $this->seed(EstructuraOrganizacionalSeeder::class);

        $general = Dependencia::query()->where('nombre', 'Secretaría General')->firstOrFail();
        $this->assertSame('Nombre corregido en el panel', $general->responsable_nombre);
        $this->assertSame('corregido@santamarta.gov.co', $general->correo);
    }

    public function test_sembrar_dos_veces_deja_las_mismas_filas(): void
    {
        $this->seed(EstructuraOrganizacionalSeeder::class);
        $cuentas = [Dependencia::query()->count(), Entidad::query()->count(), Contacto::query()->count()];

        $this->seed(EstructuraOrganizacionalSeeder::class);

        $this->assertSame($cuentas, [Dependencia::query()->count(), Entidad::query()->count(), Contacto::query()->count()]);
    }
}
