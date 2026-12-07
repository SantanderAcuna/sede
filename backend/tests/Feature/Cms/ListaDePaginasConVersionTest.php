<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.5b · La lista de páginas del panel trae la versión más reciente de cada una.
 *
 * Quien edita necesita ver, sin abrir cada página, cómo se llama y en qué estado está (borrador, en revisión,
 * publicada). El título y el estado viven en las versiones, así que la lista los trae con una sola consulta adicional
 * y no con una por página.
 */
final class ListaDePaginasConVersionTest extends TestCase
{
    use ConSitioDePrueba;
    use ConVersionesDePrueba;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
        $this->prepararLaPagina();
    }

    public function test_cada_pagina_trae_el_titulo_y_el_estado_de_su_version_mas_reciente(): void
    {
        $this->versionEn('publicado', null, 'Transparencia 1');
        $reciente = $this->versionEn('borrador', null, 'Transparencia 2');

        $respuesta = $this->actingAs($this->editorDePaginas())->getJson($this->rutaPaginas())->assertOk();

        $respuesta->assertJsonPath('data.0.version_actual.uuid', $reciente->uuid)
            ->assertJsonPath('data.0.version_actual.titulo', 'Transparencia 2')
            ->assertJsonPath('data.0.version_actual.numero_version', 2)
            ->assertJsonPath('data.0.version_actual.estado.codigo', 'borrador');
        $this->assertNotNull($respuesta->json('data.0.version_actual.updated_at'));
    }

    public function test_una_pagina_sin_versiones_trae_la_version_actual_vacia(): void
    {
        $this->actingAs($this->editorDePaginas())->getJson($this->rutaPaginas())
            ->assertOk()
            ->assertJsonPath('data.0.version_actual', null);
    }

    public function test_la_lista_no_hace_una_consulta_por_pagina(): void
    {
        $editor = $this->editorDePaginas();
        $contar = function () use ($editor): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($editor)->getJson($this->rutaPaginas())->assertOk();
            $consultas = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $consultas;
        };

        // La primera página ya tiene versión: sin ninguna, la carga ansiosa del estado ni siquiera se ejecutaría.
        $this->versionEn('borrador', null, 'Transparencia');
        // Una primera petición calienta lo que se consulta una vez por usuario (sus permisos) y no depende de las páginas.
        $contar();
        $conUna = $contar();

        foreach (['atencion', 'participa', 'tramites', 'noticias'] as $clave) {
            $pagina = $this->crearPagina($clave);
            $this->versionEn('borrador', $pagina, ucfirst($clave));
        }

        $this->assertSame($conUna, $contar(), 'Cinco páginas no deben costar más consultas que una.');
    }

    public function test_la_lista_el_detalle_y_el_alta_traen_el_uuid_del_sitio(): void
    {
        $editor = $this->editorDePaginas();

        $this->actingAs($editor)->getJson($this->rutaPaginas())
            ->assertOk()->assertJsonPath('data.0.sitio_uuid', $this->sitio->uuid);
        $this->actingAs($editor)->getJson("/api/v1/panel/cms/paginas/{$this->pagina->uuid}")
            ->assertOk()->assertJsonPath('data.sitio_uuid', $this->sitio->uuid);
        $this->actingAs($editor)->postJson($this->rutaPaginas(), ['tipo' => 'seccion', 'clave' => 'nueva-seccion'])
            ->assertCreated()->assertJsonPath('data.sitio_uuid', $this->sitio->uuid);
    }

    public function test_el_detalle_de_una_pagina_no_cambia(): void
    {
        $this->versionEn('borrador');

        $this->actingAs($this->editorDePaginas())->getJson("/api/v1/panel/cms/paginas/{$this->pagina->uuid}")
            ->assertOk()
            ->assertJsonMissingPath('data.version_actual');
    }
}
