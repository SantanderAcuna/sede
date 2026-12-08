<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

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
}
