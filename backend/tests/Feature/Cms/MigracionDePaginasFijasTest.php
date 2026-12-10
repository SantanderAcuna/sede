<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\User;
use Database\Seeders\CmsSitioSeeder;
use Database\Seeders\EntidadSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.8 · Las secciones «en preparación» del sitio pasan al CMS con `cms:migrar-paginas`.
 *
 * El comando corre en cada despliegue, así que lo que más importa es que repetirlo no duplique ni pise lo que una persona
 * editora haya cambiado después, y que la página quede publicada: el sitio ya no tiene un archivo propio para ella.
 */
final class MigracionDePaginasFijasTest extends TestCase
{
    use RefreshDatabase;

    private function sembrarElSitio(): void
    {
        $this->seed(EntidadSeeder::class);
        $this->seed(CmsSitioSeeder::class);
    }

    private function paginas(): int
    {
        return DB::table('cms.pagina')->whereIn('clave', ['servicios', 'portales'])->count();
    }

    public function test_publica_las_dos_paginas_con_los_textos_que_tenia_el_sitio(): void
    {
        $this->sembrarElSitio();

        $this->assertSame(0, Artisan::call('cms:migrar-paginas'));

        $pagina = $this->getJson('/api/v1/cms/principal/paginas/servicios')->assertOk()->json('data');
        $this->assertSame('Servicios a la Ciudadanía', $pagina['titulo']);
        $this->assertStringStartsWith('Trámites y servicios que presta la Alcaldía', $pagina['resumen']);
        $bloques = $pagina['regiones']['principal'];
        $this->assertSame(['aviso', 'enlace'], array_column($bloques, 'tipo'));
        $this->assertStringStartsWith('Esta sección está en preparación.', $bloques[0]['contenido']['mensaje']);
        $this->assertSame('Volver a la portada', $bloques[1]['contenido']['etiqueta']);

        $this->getJson('/api/v1/cms/principal/paginas/portales')->assertOk()->assertJsonPath('data.titulo', 'Portales de programas transversales');
    }

    public function test_no_anuncia_en_el_mapa_unas_secciones_todavia_vacias(): void
    {
        $this->sembrarElSitio();

        $this->assertSame(0, Artisan::call('cms:migrar-paginas'));

        $this->getJson('/api/v1/cms/principal/mapa')->assertOk()->assertJsonPath('data', []);
    }

    public function test_repetirlo_no_duplica_ni_pisa_lo_editado(): void
    {
        $this->sembrarElSitio();
        $this->assertSame(0, Artisan::call('cms:migrar-paginas'));
        DB::table('cms.pagina')->where('clave', 'servicios')->update(['orden' => 7]);

        Artisan::call('cms:migrar-paginas');

        $this->assertSame(2, $this->paginas());
        $this->assertSame(7, (int) DB::table('cms.pagina')->where('clave', 'servicios')->value('orden'));
    }

    public function test_sin_sitio_en_el_cms_no_falla_ni_crea_nada(): void
    {
        $this->assertSame(0, Artisan::call('cms:migrar-paginas'));

        $this->assertSame(0, $this->paginas());
    }

    public function test_publica_la_declaracion_de_accesibilidad_sin_citas_sin_respaldo(): void
    {
        $this->sembrarElSitio();

        $this->assertSame(0, Artisan::call('cms:migrar-paginas'));

        $pagina = $this->getJson('/api/v1/cms/principal/paginas/accesibilidad')->assertOk()->json('data');
        $bloques = $pagina['regiones']['principal'];
        $this->assertSame('Declaración de accesibilidad', $pagina['titulo']);
        $this->assertNull($pagina['resumen']);
        $this->assertStringStartsWith('Estado de accesibilidad', $pagina['seo']['descripcion']);
        $this->assertSame(
            ['texto_rico', 'tabla', 'aviso', 'texto_rico', 'criterios_accesibilidad', 'texto_rico', 'contactos_entidad', 'texto_rico', 'enlace', 'enlace'],
            array_column($bloques, 'tipo'),
        );
        $todo = json_encode($pagina, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('{entidad.nombre}', $todo);
        $this->assertStringContainsString('WCAG 2.2', $todo);
        $this->assertStringContainsString('Procuraduría', $todo);
        foreach (['numeral 9.3', 'mínimos', 'Decreto Ley 2106', 'credentials', 'Nombre, cargo'] as $sinRespaldo) {
            $this->assertStringNotContainsString($sinRespaldo, $todo);
        }
        $this->assertCount(13, $bloques[1]['contenido']['filas']);
    }

    /** Deja la declaración como la dejaba una versión anterior del sembrado: sin el bloque de criterios. */
    public function test_publica_la_pagina_de_atencion_con_los_datos_de_la_entidad_como_variables(): void
    {
        $this->sembrarElSitio();

        $this->assertSame(0, Artisan::call('cms:migrar-paginas'));

        $pagina = $this->getJson('/api/v1/cms/principal/paginas/atencion')->assertOk()->json('data');
        $bloques = $pagina['regiones']['principal'];
        $this->assertSame('Canales de atención y sedes', $pagina['titulo']);
        $this->assertSame(
            ['texto_rico', 'enlace', 'enlace', 'texto_rico', 'tabla', 'texto_rico', 'contactos_entidad', 'texto_rico', 'enlace', 'enlace', 'enlace', 'texto_rico', 'enlace', 'enlace'],
            array_column($bloques, 'tipo'),
        );
        // Ningún dato de la entidad queda escrito a mano: nombre, dirección, código postal y horario son variables.
        $todo = json_encode($pagina, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->assertStringContainsString('{entidad.nombre}', $todo);
        $this->assertStringNotContainsString('Santa Marta', $todo);
        $this->assertSame(
            [['Dirección', '{entidad.direccion}'], ['Código postal', '{entidad.codigo_postal}'], ['Horario de atención', '{entidad.horario}']],
            $bloques[4]['contenido']['filas'],
        );
        // Los tres servicios en línea ya funcionan: la página no puede seguir diciendo que están en preparación.
        $this->assertStringNotContainsString('en preparación', $todo);
        $this->assertSame(['/dependencias', '/sedes', '/tramites', '/pqrsd', '/seguimiento', '/accesibilidad', '/'], array_values(array_filter(array_map(
            static fn (array $bloque): ?string => $bloque['tipo'] === 'enlace' ? $bloque['contenido']['url'] : null,
            $bloques,
        ))));
    }

    private function dejarlaDesactualizada(): void
    {
        $this->assertSame(0, Artisan::call('cms:migrar-paginas'));
        $version = (int) DB::table('cms.pagina_version')->join('cms.pagina', 'cms.pagina.id', '=', 'cms.pagina_version.pagina_id')->where('clave', 'accesibilidad')->where('es_publicada', true)->value('cms.pagina_version.id');
        $tipo = (int) DB::table('cms.tipo_bloque')->where('codigo', 'criterios_accesibilidad')->value('id');
        DB::unprepared('SET CONSTRAINTS ALL IMMEDIATE');
        DB::unprepared('ALTER TABLE cms.bloque DISABLE TRIGGER USER');
        DB::table('cms.bloque')->where('pagina_version_id', $version)->where('tipo_bloque_id', $tipo)->delete();
        DB::unprepared('ALTER TABLE cms.bloque ENABLE TRIGGER USER');
    }

    /** @return list<string> */
    private function tiposPublicados(string $slug): array
    {
        return array_column($this->getJson("/api/v1/cms/principal/paginas/{$slug}")->assertOk()->json('data.regiones.principal'), 'tipo');
    }

    public function test_actualiza_una_pagina_sembrada_que_nadie_edito(): void
    {
        $this->sembrarElSitio();
        $this->dejarlaDesactualizada();
        $this->assertNotContains('criterios_accesibilidad', $this->tiposPublicados('accesibilidad'));

        Artisan::call('cms:migrar-paginas');

        $this->assertContains('criterios_accesibilidad', $this->tiposPublicados('accesibilidad'));
        $versiones = DB::table('cms.pagina_version')->join('cms.pagina', 'cms.pagina.id', '=', 'cms.pagina_version.pagina_id')->where('clave', 'accesibilidad')->orderBy('numero_version')->get(['numero_version', 'es_publicada', 'motivo_retiro']);
        $this->assertSame([1, 2], $versiones->pluck('numero_version')->map(fn ($n): int => (int) $n)->all());
        $this->assertSame([false, true], $versiones->pluck('es_publicada')->map(fn ($v): bool => (bool) $v)->all());
        $this->assertStringContainsString('Sustituida por la versión 2', (string) $versiones->first()?->motivo_retiro);
    }

    public function test_no_toca_una_pagina_que_una_persona_edito(): void
    {
        $this->sembrarElSitio();
        $this->dejarlaDesactualizada();
        DB::table('cms.pagina_version')->update(['autor_id' => User::factory()->create()->id]);

        Artisan::call('cms:migrar-paginas');

        $this->assertNotContains('criterios_accesibilidad', $this->tiposPublicados('accesibilidad'));
        $this->assertSame(1, (int) DB::table('cms.pagina_version')->join('cms.pagina', 'cms.pagina.id', '=', 'cms.pagina_version.pagina_id')->where('clave', 'accesibilidad')->count());
    }

    public function test_una_pagina_al_dia_no_crea_otra_version(): void
    {
        $this->sembrarElSitio();
        $this->assertSame(0, Artisan::call('cms:migrar-paginas'));

        Artisan::call('cms:migrar-paginas');

        $this->assertSame(1, (int) DB::table('cms.pagina_version')->join('cms.pagina', 'cms.pagina.id', '=', 'cms.pagina_version.pagina_id')->where('clave', 'accesibilidad')->count());
    }
}
