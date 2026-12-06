<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\Cms\Pagina;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F7.2a · Árbol de páginas del CMS desde el panel: alta, listado, edición y movimiento.
 *
 * Las reglas del árbol viven en la base de datos (`CmsEsquemaTest` las prueba allí); aquí se comprueba que la API las
 * deje pasar o las rechace con un 422 legible y no con un 500, además de los permisos y la bitácora.
 */
final class PaginasPanelTest extends TestCase
{
    use ConSitioDePrueba;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
    }

    /**
     * @param  array<string, mixed>  $cambios  Campos que sustituyen o añaden a los de una sección con esa clave.
     * @return array<string, mixed>
     */
    private function datos(string $clave = 'transparencia', array $cambios = []): array
    {
        return array_merge(['tipo' => 'seccion', 'clave' => $clave], $cambios);
    }

    private function crear(User $usuario, string $clave, ?string $padreUuid = null): string
    {
        return (string) $this->actingAs($usuario)
            ->postJson($this->rutaPaginas(), $this->datos($clave, ['padre_uuid' => $padreUuid]))
            ->assertCreated()
            ->json('data.uuid');
    }

    public function test_sin_permiso_no_se_listan_sitios_ni_paginas(): void
    {
        $sinPermisos = User::factory()->create();

        $this->actingAs($sinPermisos)->getJson('/api/v1/panel/cms/sitios')->assertForbidden();
        $this->actingAs($sinPermisos)->getJson($this->rutaPaginas())->assertForbidden();
    }

    public function test_lista_los_sitios_y_los_catalogos_del_formulario(): void
    {
        $editor = $this->editorDePaginas();

        $this->actingAs($editor)->getJson('/api/v1/panel/cms/sitios')
            ->assertOk()
            ->assertJsonPath('data.0.uuid', $this->sitio->uuid)
            ->assertJsonPath('data.0.es_micrositio', false);

        $catalogos = $this->actingAs($editor)->getJson('/api/v1/panel/cms/catalogos')->assertOk();
        $this->assertContains('seccion', array_column($catalogos->json('data.tipos_pagina'), 'codigo'));
        $this->assertContains('es-CO', array_column($catalogos->json('data.idiomas'), 'codigo'));
    }

    public function test_crea_una_pagina_y_la_lista_en_su_orden(): void
    {
        $editor = $this->editorDePaginas();

        $this->actingAs($editor)->postJson($this->rutaPaginas(), $this->datos('transparencia', ['orden' => 2]))
            ->assertCreated()
            ->assertJsonPath('data.clave', 'transparencia')
            ->assertJsonPath('data.tipo.codigo', 'seccion')
            ->assertJsonPath('data.padre_uuid', null)
            ->assertJsonPath('data.activa', true)
            ->assertJsonPath('data.visible_mapa_sitio', true);
        $this->actingAs($editor)->postJson($this->rutaPaginas(), $this->datos('atencion', ['orden' => 1]))->assertCreated();

        $claves = array_column($this->actingAs($editor)->getJson($this->rutaPaginas())->assertOk()->json('data'), 'clave');
        $this->assertSame(['atencion', 'transparencia'], $claves);
    }

    public function test_una_pagina_hija_apunta_a_su_padre_y_el_padre_debe_ser_del_mismo_sitio(): void
    {
        $editor = $this->editorDePaginas();
        $padre = $this->crear($editor, 'transparencia');

        $this->actingAs($editor)->postJson($this->rutaPaginas(), $this->datos('normativa', ['padre_uuid' => $padre]))
            ->assertCreated()->assertJsonPath('data.padre_uuid', $padre);

        $this->actingAs($editor)->postJson($this->rutaPaginas(), $this->datos('huerfana', ['padre_uuid' => '11111111-1111-4111-8111-111111111111']))
            ->assertStatus(422)->assertJsonValidationErrors(['padre_uuid']);
    }

    public function test_rechaza_clave_repetida_clave_invalida_y_tipo_inexistente(): void
    {
        $editor = $this->editorDePaginas();
        $this->crear($editor, 'transparencia');

        $this->actingAs($editor)->postJson($this->rutaPaginas(), $this->datos('transparencia'))
            ->assertStatus(422)->assertJsonValidationErrors(['clave']);
        $this->actingAs($editor)->postJson($this->rutaPaginas(), $this->datos('Con Mayúsculas'))
            ->assertStatus(422)->assertJsonValidationErrors(['clave']);
        $this->actingAs($editor)->postJson($this->rutaPaginas(), $this->datos('otra', ['tipo' => 'no-existe']))
            ->assertStatus(422)->assertJsonValidationErrors(['tipo']);
    }

    public function test_el_sitio_tiene_una_sola_portada(): void
    {
        $editor = $this->editorDePaginas();
        $this->actingAs($editor)->postJson($this->rutaPaginas(), $this->datos('inicio', ['tipo' => 'inicio', 'es_inicio' => true]))->assertCreated();

        $this->actingAs($editor)->postJson($this->rutaPaginas(), $this->datos('inicio-2', ['tipo' => 'inicio', 'es_inicio' => true]))
            ->assertStatus(422)->assertJsonValidationErrors(['es_inicio']);
    }

    public function test_mover_una_pagina_dentro_de_su_descendiente_se_rechaza_con_422(): void
    {
        $editor = $this->editorDePaginas();
        $a = $this->crear($editor, 'a');
        $b = $this->crear($editor, 'b', $a);

        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/paginas/{$a}", ['padre_uuid' => $b])
            ->assertStatus(422)->assertJsonValidationErrors(['padre_uuid']);
        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/paginas/{$a}", ['padre_uuid' => $a])
            ->assertStatus(422)->assertJsonValidationErrors(['padre_uuid']);
    }

    public function test_el_arbol_admite_como_maximo_ocho_niveles(): void
    {
        $editor = $this->editorDePaginas();
        $padre = null;
        for ($nivel = 1; $nivel <= 8; $nivel++) {
            $padre = $this->crear($editor, "nivel-{$nivel}", $padre);
        }

        $this->actingAs($editor)->postJson($this->rutaPaginas(), $this->datos('nivel-9', ['padre_uuid' => $padre]))
            ->assertStatus(422)->assertJsonValidationErrors(['padre_uuid']);
    }

    public function test_edita_y_mueve_una_pagina_sin_cambiar_lo_que_no_se_envia(): void
    {
        $editor = $this->editorDePaginas();
        $a = $this->crear($editor, 'a');
        $b = $this->crear($editor, 'b');

        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/paginas/{$b}", ['padre_uuid' => $a, 'orden' => 5, 'activa' => false])
            ->assertOk()
            ->assertJsonPath('data.padre_uuid', $a)
            ->assertJsonPath('data.orden', 5)
            ->assertJsonPath('data.activa', false)
            ->assertJsonPath('data.clave', 'b');

        $this->actingAs($editor)->patchJson("/api/v1/panel/cms/paginas/{$b}", ['padre_uuid' => null])
            ->assertOk()->assertJsonPath('data.padre_uuid', null)->assertJsonPath('data.orden', 5);
    }

    public function test_solo_ver_no_permite_crear_ni_editar(): void
    {
        $editor = $this->editorDePaginas();
        $pagina = $this->crear($editor, 'a');
        $lector = $this->usuarioCon(['paginas.ver']);

        $this->actingAs($lector)->getJson("/api/v1/panel/cms/paginas/{$pagina}")->assertOk();
        $this->actingAs($lector)->postJson($this->rutaPaginas(), $this->datos('b'))->assertForbidden();
        $this->actingAs($lector)->patchJson("/api/v1/panel/cms/paginas/{$pagina}", ['orden' => 3])->assertForbidden();
    }

    public function test_la_bitacora_del_cms_guarda_quien_hizo_el_cambio_y_no_arrastra_al_usuario_a_la_siguiente_peticion(): void
    {
        $editor = $this->editorDePaginas();
        $uuid = $this->crear($editor, 'a');

        $id = (int) Pagina::query()->where('uuid', $uuid)->value('id');
        $registro = DB::table('cms.auditoria_cambio')->where('tabla_afectada', 'pagina')->where('registro_id', $id)->where('operacion', 'INSERT')->first();

        $this->assertNotNull($registro, 'el alta de la página debe quedar en la bitácora');
        $this->assertSame($editor->id, (int) $registro->usuario_id);
        $this->assertSame('', (string) DB::selectOne("SELECT current_setting('app.user_id', true) AS valor")->valor, 'se limpia al terminar la petición');
    }
}
