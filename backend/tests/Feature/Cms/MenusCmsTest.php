<?php

declare(strict_types=1);

namespace Tests\Feature\Cms;

use App\Models\AuditLog;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * F7.7 · Menús del sitio en el CMS: menús, ítems anidados, destinos, posiciones y profundidad.
 *
 * Lo que importa a quien edita: que cada acción pida su permiso, que un ítem apunte a una página del sitio o a una
 * dirección (o solo agrupe), que no se pueda pasar de la profundidad del menú ni crear ciclos, y que dos ítems no
 * compartan posición.
 */
final class MenusCmsTest extends TestCase
{
    use ConSitioDePrueba;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararElCms();
    }

    private function gestor(): User
    {
        return $this->usuarioCon(['menus.ver', 'menus.crear', 'menus.editar', 'menus.eliminar']);
    }

    private function base(): string
    {
        return '/api/v1/panel/cms';
    }

    /** @param array<string, mixed> $extra */
    private function crearMenu(User $gestor, array $extra = []): string
    {
        $respuesta = $this->actingAs($gestor)->postJson("{$this->base()}/sitios/{$this->sitio->uuid}/menus", $extra + [
            'clave' => 'principal', 'nombre' => 'Menú principal', 'ubicacion' => 'principal', 'maxima_profundidad' => 2,
        ]);
        $respuesta->assertCreated();

        return (string) $respuesta->json('data.uuid');
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return TestResponse<JsonResponse>
     */
    private function agregar(User $gestor, string $menu, array $extra): TestResponse
    {
        return $this->actingAs($gestor)->postJson("{$this->base()}/menus/{$menu}/items", $extra);
    }

    public function test_crea_un_menu_y_lo_lista_con_su_ubicacion(): void
    {
        $gestor = $this->gestor();
        $uuid = $this->crearMenu($gestor);

        $this->actingAs($gestor)->getJson("{$this->base()}/sitios/{$this->sitio->uuid}/menus")
            ->assertOk()
            ->assertJsonPath('data.0.uuid', $uuid)
            ->assertJsonPath('data.0.ubicacion.codigo', 'principal')
            ->assertJsonPath('data.0.items_count', 0);
        $this->assertSame($gestor->id, (int) Menu::query()->firstOrFail()->created_by);
        $this->assertTrue(AuditLog::query()->where('accion', 'menu_creado')->exists());
    }

    public function test_rechaza_clave_repetida_ubicacion_inexistente_y_clave_mal_formada(): void
    {
        $gestor = $this->gestor();
        $this->crearMenu($gestor);
        $ruta = "{$this->base()}/sitios/{$this->sitio->uuid}/menus";

        $this->actingAs($gestor)->postJson($ruta, ['clave' => 'principal', 'nombre' => 'Otro', 'ubicacion' => 'pie'])
            ->assertUnprocessable()->assertJsonValidationErrors(['clave']);
        $this->actingAs($gestor)->postJson($ruta, ['clave' => 'otro', 'nombre' => 'Otro', 'ubicacion' => 'no-existe'])
            ->assertUnprocessable()->assertJsonValidationErrors(['ubicacion']);
        $this->actingAs($gestor)->postJson($ruta, ['clave' => 'Con Espacios', 'nombre' => 'x', 'ubicacion' => 'pie'])
            ->assertUnprocessable()->assertJsonValidationErrors(['clave']);
    }

    public function test_no_permite_cambiar_la_ubicacion_de_un_menu(): void
    {
        $gestor = $this->gestor();
        $menu = $this->crearMenu($gestor);

        $this->actingAs($gestor)->patchJson("{$this->base()}/menus/{$menu}", ['ubicacion' => 'pie'])
            ->assertUnprocessable()->assertJsonValidationErrors(['ubicacion']);
    }

    public function test_agrega_items_con_direccion_o_como_agrupador_y_los_devuelve_con_su_padre(): void
    {
        $gestor = $this->gestor();
        $menu = $this->crearMenu($gestor);

        $grupo = $this->agregar($gestor, $menu, ['etiqueta' => 'Atención', 'url_externa' => '#'])->assertCreated()->json('data.uuid');
        $this->agregar($gestor, $menu, ['etiqueta' => 'Trámites', 'url_externa' => '/tramites', 'padre_uuid' => $grupo])
            ->assertCreated()->assertJsonPath('data.padre_uuid', $grupo)->assertJsonPath('data.orden', 1);

        $this->actingAs($gestor)->getJson("{$this->base()}/menus/{$menu}")
            ->assertOk()->assertJsonCount(2, 'data.items')->assertJsonPath('data.items.0.etiqueta', 'Atención');
    }

    public function test_exige_un_destino_y_valida_su_formato(): void
    {
        $gestor = $this->gestor();
        $menu = $this->crearMenu($gestor);

        $this->agregar($gestor, $menu, ['etiqueta' => 'Sin destino'])->assertUnprocessable()->assertJsonValidationErrors(['url_externa']);
        $this->agregar($gestor, $menu, ['etiqueta' => 'Mal', 'url_externa' => 'javascript:alert(1)'])
            ->assertUnprocessable()->assertJsonValidationErrors(['url_externa']);
        $this->agregar($gestor, $menu, ['etiqueta' => 'Protocolo relativo', 'url_externa' => '//evil.example'])
            ->assertUnprocessable()->assertJsonValidationErrors(['url_externa']);
    }

    public function test_rechaza_una_pagina_que_no_es_del_sitio(): void
    {
        $gestor = $this->gestor();
        $menu = $this->crearMenu($gestor);

        $this->agregar($gestor, $menu, ['etiqueta' => 'Página', 'pagina_uuid' => '0194a8f0-0000-7000-8000-000000000000'])
            ->assertUnprocessable()->assertJsonValidationErrors(['pagina_uuid']);
    }

    public function test_respeta_la_profundidad_maxima_del_menu(): void
    {
        $gestor = $this->gestor();
        $menu = $this->crearMenu($gestor);
        $raiz = $this->agregar($gestor, $menu, ['etiqueta' => 'Nivel 1', 'url_externa' => '#'])->json('data.uuid');
        $hijo = $this->agregar($gestor, $menu, ['etiqueta' => 'Nivel 2', 'url_externa' => '#', 'padre_uuid' => $raiz])->json('data.uuid');

        $this->agregar($gestor, $menu, ['etiqueta' => 'Nivel 3', 'url_externa' => '/x', 'padre_uuid' => $hijo])
            ->assertUnprocessable()->assertJsonValidationErrors(['padre_uuid']);
        $this->actingAs($gestor)->patchJson("{$this->base()}/menus/{$menu}", ['maxima_profundidad' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors(['maxima_profundidad']);
    }

    public function test_no_permite_dos_items_en_la_misma_posicion(): void
    {
        $gestor = $this->gestor();
        $menu = $this->crearMenu($gestor);
        $this->agregar($gestor, $menu, ['etiqueta' => 'A', 'url_externa' => '/a', 'orden' => 5])->assertCreated();

        $this->agregar($gestor, $menu, ['etiqueta' => 'B', 'url_externa' => '/b', 'orden' => 5])
            ->assertUnprocessable()->assertJsonValidationErrors(['orden']);
    }

    public function test_mover_un_item_dentro_de_su_rama_se_rechaza(): void
    {
        $gestor = $this->gestor();
        $menu = $this->crearMenu($gestor, ['clave' => 'ancho', 'maxima_profundidad' => 3]);
        $raiz = $this->agregar($gestor, $menu, ['etiqueta' => 'Raíz', 'url_externa' => '#'])->json('data.uuid');
        $hijo = $this->agregar($gestor, $menu, ['etiqueta' => 'Hijo', 'url_externa' => '#', 'padre_uuid' => $raiz])->json('data.uuid');

        $this->actingAs($gestor)->patchJson("{$this->base()}/menu-items/{$raiz}", ['padre_uuid' => $hijo])
            ->assertUnprocessable()->assertJsonValidationErrors(['padre_uuid']);
        $this->actingAs($gestor)->patchJson("{$this->base()}/menu-items/{$raiz}", ['padre_uuid' => $raiz])
            ->assertUnprocessable()->assertJsonValidationErrors(['padre_uuid']);
    }

    public function test_edita_un_item_y_cambia_su_destino(): void
    {
        $gestor = $this->gestor();
        $menu = $this->crearMenu($gestor);
        $item = $this->agregar($gestor, $menu, ['etiqueta' => 'Antes', 'url_externa' => '/antes'])->json('data.uuid');

        $this->actingAs($gestor)->patchJson("{$this->base()}/menu-items/{$item}", ['etiqueta' => 'Después', 'url_externa' => 'https://www.gov.co', 'target' => '_blank'])
            ->assertOk()->assertJsonPath('data.etiqueta', 'Después')->assertJsonPath('data.url_externa', 'https://www.gov.co')->assertJsonPath('data.target', '_blank');
    }

    public function test_retira_un_item_sin_hijos_y_rechaza_el_que_los_tiene(): void
    {
        $gestor = $this->gestor();
        $menu = $this->crearMenu($gestor);
        $raiz = $this->agregar($gestor, $menu, ['etiqueta' => 'Raíz', 'url_externa' => '#'])->json('data.uuid');
        $hijo = $this->agregar($gestor, $menu, ['etiqueta' => 'Hijo', 'url_externa' => '/h', 'padre_uuid' => $raiz])->json('data.uuid');

        $this->actingAs($gestor)->deleteJson("{$this->base()}/menu-items/{$raiz}")->assertUnprocessable()->assertJsonValidationErrors(['item']);
        $this->actingAs($gestor)->deleteJson("{$this->base()}/menu-items/{$hijo}")->assertOk();
        $this->actingAs($gestor)->deleteJson("{$this->base()}/menu-items/{$raiz}")->assertOk();
        $this->actingAs($gestor)->deleteJson("{$this->base()}/menu-items/{$raiz}")->assertUnprocessable()->assertJsonValidationErrors(['item']);
        $this->assertTrue(AuditLog::query()->where('accion', 'menu_item_retirado')->exists());
        $this->assertSame(2, MenuItem::query()->whereNotNull('retirado_en')->count());
        $this->actingAs($gestor)->getJson("{$this->base()}/menus/{$menu}")->assertOk()->assertJsonCount(0, 'data.items');
    }

    public function test_cada_accion_pide_su_permiso(): void
    {
        $gestor = $this->gestor();
        $menu = $this->crearMenu($gestor);
        $item = $this->agregar($gestor, $menu, ['etiqueta' => 'A', 'url_externa' => '/a'])->json('data.uuid');
        $lector = $this->usuarioCon(['menus.ver']);

        $this->actingAs($lector)->getJson("{$this->base()}/menus/{$menu}")->assertOk();
        $this->actingAs($lector)->postJson("{$this->base()}/sitios/{$this->sitio->uuid}/menus", ['clave' => 'x', 'nombre' => 'x', 'ubicacion' => 'pie'])->assertForbidden();
        $this->actingAs($lector)->patchJson("{$this->base()}/menus/{$menu}", ['nombre' => 'x'])->assertForbidden();
        $this->actingAs($lector)->postJson("{$this->base()}/menus/{$menu}/items", ['etiqueta' => 'x', 'url_externa' => '/x'])->assertForbidden();
        $this->actingAs($lector)->patchJson("{$this->base()}/menu-items/{$item}", ['etiqueta' => 'x'])->assertForbidden();
        $this->actingAs($lector)->deleteJson("{$this->base()}/menu-items/{$item}")->assertForbidden();
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson("{$this->base()}/sitios/{$this->sitio->uuid}/menus")->assertUnauthorized();
    }
}
