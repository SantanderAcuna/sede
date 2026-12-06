<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F7.2a · Rutas (slugs por idioma) de una página: única por sitio e idioma y una sola canónica por página e idioma.
 */
final class RutasDePaginaPanelTest extends TestCase
{
    use ConSitioDePrueba;
    use RefreshDatabase;

    private User $editor;

    private string $pagina;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
        $this->editor = $this->editorDePaginas();
        $this->pagina = $this->nuevaPagina('transparencia');
    }

    private function nuevaPagina(string $clave): string
    {
        return (string) $this->actingAs($this->editor)
            ->postJson($this->rutaPaginas(), ['tipo' => 'seccion', 'clave' => $clave])
            ->assertCreated()->json('data.uuid');
    }

    /** @return array<string, mixed> */
    private function ruta(string $slug, bool $canonica = false, string $idioma = 'es-CO'): array
    {
        return ['idioma' => $idioma, 'slug' => $slug, 'es_canonica' => $canonica];
    }

    private function agregar(string $pagina, string $slug, bool $canonica = false): string
    {
        return (string) $this->actingAs($this->editor)
            ->postJson("/api/v1/panel/cms/paginas/{$pagina}/rutas", $this->ruta($slug, $canonica))
            ->assertCreated()->json('data.uuid');
    }

    public function test_la_primera_ruta_de_un_idioma_es_canonica_aunque_no_se_pida(): void
    {
        $this->actingAs($this->editor)->postJson("/api/v1/panel/cms/paginas/{$this->pagina}/rutas", $this->ruta('transparencia'))
            ->assertCreated()
            ->assertJsonPath('data.slug', 'transparencia')
            ->assertJsonPath('data.idioma', 'es-CO')
            ->assertJsonPath('data.es_canonica', true);
    }

    public function test_una_segunda_ruta_no_es_canonica_y_la_pagina_las_muestra_en_su_detalle(): void
    {
        $this->agregar($this->pagina, 'transparencia');
        $this->agregar($this->pagina, 'transparencia-y-acceso');

        $rutas = $this->actingAs($this->editor)->getJson("/api/v1/panel/cms/paginas/{$this->pagina}")->assertOk()->json('data.rutas');

        $this->assertCount(2, $rutas);
        $this->assertSame([true, false], array_column($rutas, 'es_canonica'));
    }

    public function test_marcar_otra_ruta_como_canonica_quita_la_anterior(): void
    {
        $this->agregar($this->pagina, 'transparencia');
        $segunda = $this->agregar($this->pagina, 'transparencia-y-acceso');

        $this->actingAs($this->editor)->patchJson("/api/v1/panel/cms/rutas/{$segunda}", $this->ruta('transparencia-y-acceso', true))
            ->assertOk()->assertJsonPath('data.es_canonica', true);

        $rutas = $this->actingAs($this->editor)->getJson("/api/v1/panel/cms/paginas/{$this->pagina}")->json('data.rutas');
        $this->assertSame(['transparencia-y-acceso'], array_column(array_filter($rutas, static fn (array $r): bool => $r['es_canonica']), 'slug'));
    }

    public function test_el_slug_no_se_repite_entre_paginas_del_mismo_sitio_e_idioma(): void
    {
        $otra = $this->nuevaPagina('atencion');
        $this->agregar($this->pagina, 'transparencia');

        $this->actingAs($this->editor)->postJson("/api/v1/panel/cms/paginas/{$otra}/rutas", $this->ruta('transparencia'))
            ->assertStatus(422)->assertJsonValidationErrors(['slug']);
    }

    public function test_rechaza_un_slug_invalido_y_un_idioma_inexistente(): void
    {
        $this->actingAs($this->editor)->postJson("/api/v1/panel/cms/paginas/{$this->pagina}/rutas", $this->ruta('Con Espacios'))
            ->assertStatus(422)->assertJsonValidationErrors(['slug']);
        $this->actingAs($this->editor)->postJson("/api/v1/panel/cms/paginas/{$this->pagina}/rutas", $this->ruta('valido', false, 'xx-XX'))
            ->assertStatus(422)->assertJsonValidationErrors(['idioma']);
    }

    public function test_la_ruta_canonica_no_se_elimina_pero_las_demas_si(): void
    {
        $canonica = $this->agregar($this->pagina, 'transparencia');
        $alterna = $this->agregar($this->pagina, 'transparencia-y-acceso');

        $this->actingAs($this->editor)->deleteJson("/api/v1/panel/cms/rutas/{$canonica}")
            ->assertStatus(422)->assertJsonValidationErrors(['ruta']);
        $this->actingAs($this->editor)->deleteJson("/api/v1/panel/cms/rutas/{$alterna}")->assertOk();

        $this->assertCount(1, $this->actingAs($this->editor)->getJson("/api/v1/panel/cms/paginas/{$this->pagina}")->json('data.rutas'));
    }

    public function test_sin_permiso_de_editar_no_se_tocan_las_rutas(): void
    {
        $lector = $this->usuarioCon(['paginas.ver']);

        $this->actingAs($lector)->postJson("/api/v1/panel/cms/paginas/{$this->pagina}/rutas", $this->ruta('transparencia'))->assertForbidden();
    }
}
