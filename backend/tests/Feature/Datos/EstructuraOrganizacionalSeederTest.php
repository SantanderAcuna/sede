<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use App\Enums\TipoDependencia;
use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Support\Tramites\ContactoPublicable;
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
        $this->assertSame(TipoDependencia::SECRETARIA, $hacienda->tipo);
        $this->assertNotNull($tesoreria->fecha_publicacion, 'Una dependencia sembrada sin publicar no se vería en el sitio.');
    }

    public function test_las_secretarias_de_ejecucion_cuelgan_de_su_sector(): void
    {
        $this->seed(EstructuraOrganizacionalSeeder::class);

        $sectores = Dependencia::query()->where('tipo', TipoDependencia::SECTOR->value)->orderBy('orden')->get();
        $this->assertCount(9, $sectores);

        $social = $sectores->firstWhere('nombre', 'Sector Social');
        $this->assertNotNull($social);
        $this->assertSame(
            ['Secretaría de Promoción Social, Inclusión y Equidad', 'Secretaría de la Mujer y Equidad de Género'],
            Dependencia::query()->where('dependencia_padre_id', $social->id)->orderBy('orden')->pluck('nombre')->all(),
        );
        $this->assertTrue(Dependencia::query()->where('nombre', 'Consejo de Gobierno CODFIS')->exists());
    }

    public function test_los_nombres_repetidos_van_sin_sufijo_cada_uno_bajo_su_secretaria(): void
    {
        $this->seed(EstructuraOrganizacionalSeeder::class);

        $padres = Dependencia::query()->with('padre')->where('nombre', 'Oficina de Apoyo a la Gestión')->get()
            ->map(static fn (Dependencia $d): ?string => $d->padre?->nombre)->sort()->values()->all();

        $this->assertSame(['Secretaría de Cultura', 'Secretaría de Educación', 'Secretaría de Salud'], $padres);
        $this->assertSame(0, Dependencia::query()->where('nombre', 'like', '%(Secretaría%')->count());
    }

    public function test_mueve_y_renombra_las_filas_de_la_primera_siembra_sin_duplicarlas(): void
    {
        // La primera versión colgaba las secretarías del Despacho y usaba sufijos.
        $alcaldia = (int) Entidad::query()->raiz()->value('id');
        $despacho = Dependencia::create(['nombre' => 'Despacho del Alcalde', 'entidad_id' => $alcaldia, 'orden' => 1]);
        $cultura = Dependencia::create(['nombre' => 'Secretaría de Cultura', 'entidad_id' => $alcaldia, 'dependencia_padre_id' => $despacho->id, 'orden' => 2]);
        $apoyo = Dependencia::create(['nombre' => 'Oficina de Apoyo a la Gestión (Secretaría de Cultura)', 'entidad_id' => $alcaldia, 'dependencia_padre_id' => $cultura->id, 'orden' => 3]);

        $this->seed(EstructuraOrganizacionalSeeder::class);

        $this->assertSame(1, Dependencia::query()->where('nombre', 'Secretaría de Cultura')->count());
        $this->assertSame('Sector Cultural', Dependencia::query()->findOrFail($cultura->id)->padre?->nombre);
        $this->assertSame('Oficina de Apoyo a la Gestión', Dependencia::query()->findOrFail($apoyo->id)->nombre);
    }

    public function test_retira_las_que_no_figuran_en_el_organigrama_oficial(): void
    {
        $this->seed(EstructuraOrganizacionalSeeder::class);

        $publicas = array_column((array) $this->getJson('/api/v1/entidad')->json('data.dependencias'), 'nombre');

        foreach (['Alcaldía Local 1', 'Alcaldía Local 2', 'Alcaldía Local 3', 'Gerencia de Ciudad', 'Oficina de Protocolo'] as $nombre) {
            $this->assertNotContains($nombre, $publicas);
        }

        // Retiro lógico: la fila se conserva para quien la tenga enlazada.
        $this->assertNotNull(Dependencia::query()->where('nombre', 'Alcaldía Local 1')->value('retirado_en'));
    }

    public function test_siembra_correo_direccion_y_horario_del_directorio_institucional(): void
    {
        $this->seed(EstructuraOrganizacionalSeeder::class);

        $gobierno = Dependencia::query()->with('contactos.tipo')->where('nombre', 'Secretaría de Gobierno')->firstOrFail();
        $tipos = $gobierno->contactos->map(static fn (Contacto $c): string => (string) $c->tipo?->codigo)->all();

        $this->assertNotNull($gobierno->correo);
        $this->assertContains('direccion', $tipos);
        $this->assertContains('horario', $tipos);
    }

    public function test_volver_a_sembrar_no_deshace_lo_retirado_o_renombrado_en_el_panel(): void
    {
        // El despliegue siembra siempre: una vez cargada la estructura, manda el panel.
        $this->seed(EstructuraOrganizacionalSeeder::class);
        Dependencia::query()->where('nombre', 'Dirección de Rentas')->update(['retirado_en' => now()]);
        Dependencia::query()->where('nombre', 'Dirección de Tesorería')->update(['nombre' => 'Tesorería Distrital']);
        $cuentas = [Dependencia::query()->count(), Contacto::query()->count()];

        $this->seed(EstructuraOrganizacionalSeeder::class);

        $this->assertSame($cuentas, [Dependencia::query()->count(), Contacto::query()->count()]);
        $this->assertFalse(Dependencia::query()->where('nombre', 'Dirección de Tesorería')->exists());
        $this->assertSame(0, Dependencia::query()->activas()->where('nombre', 'Dirección de Rentas')->count());
    }

    public function test_publica_buzones_institucionales_y_el_fijo_de_cada_adscrita(): void
    {
        $this->seed(EstructuraOrganizacionalSeeder::class);

        $this->assertFalse(Dependencia::query()->where('correo', 'like', 'hideraldo%')->exists());
        $this->assertSame(0, Contacto::query()->where('valor', '605 435 1719')->whereNotNull('dependencia_id')->count());
        $this->assertSame('+57 605 430 3090', Entidad::query()->where('sigla', 'DADSA')->value('telefono'));
    }

    public function test_no_publica_telefonos_moviles(): void
    {
        $this->seed(EstructuraOrganizacionalSeeder::class);

        $moviles = Contacto::query()->whereHas('tipo', fn ($tipo) => $tipo->where('codigo', 'telefono'))->pluck('valor')
            ->merge(Entidad::query()->pluck('telefono'))
            ->filter(static fn (mixed $valor): bool => is_string($valor) && ! ContactoPublicable::esInstitucional($valor));

        $this->assertSame([], $moviles->values()->all());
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
        $salud = Dependencia::query()->where('nombre', 'Secretaría de la Mujer y Equidad de Género')->firstOrFail();
        $telefono = Contacto::query()->where('dependencia_id', $salud->id)
            ->whereHas('tipo', fn ($tipo) => $tipo->where('codigo', 'telefono'))->firstOrFail();
        $this->assertSame('605 420 9632', $telefono->valor);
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
