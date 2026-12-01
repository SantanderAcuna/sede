<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\AuditLog;
use App\Models\Menu;
use App\Models\MenuUbicacion;
use App\Models\User;
use Database\Seeders\MenuSeeder;
use Database\Seeders\MenuUbicacionSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PanelMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PermissionSeeder::class, MenuUbicacionSeeder::class, MenuSeeder::class]);
    }

    /** @param list<string> $acciones */
    private function gestor(array $acciones): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(array_map(static fn (string $a): string => "menus.{$a}", $acciones));

        return $usuario;
    }

    public function test_sin_sesion_401_y_sin_permiso_403(): void
    {
        $this->getJson('/api/v1/panel/menus')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/v1/panel/menus')->assertForbidden();
    }

    public function test_lista_y_crea_un_item_del_menu_publico(): void
    {
        $gestor = $this->gestor(['ver', 'crear']);
        $principal = MenuUbicacion::query()->where('codigo', 'principal')->value('id');

        $listado = $this->actingAs($gestor)->getJson('/api/v1/panel/menus?ambito=sitio');
        $listado->assertOk()->assertJsonPath('success', true);
        $this->assertGreaterThanOrEqual(4, (int) $listado->json('meta.total'));

        $alta = $this->actingAs($gestor)->postJson('/api/v1/panel/menus', [
            'slug' => 'directorio',
            'etiqueta' => 'Directorio',
            'ruta' => '/dependencias',
            'ambito' => 'sitio',
            'ubicacion_id' => $principal,
            'orden' => 10,
            'tipo' => 'interno',
            'activo' => true,
            'en_sitemap' => true,
            'en_mapa_sitio' => true,
            'role_ids' => [],
        ]);

        $alta->assertCreated()->assertJsonPath('data.slug', 'directorio')->assertJsonPath('data.ambito', 'sitio');
        $this->assertDatabaseHas('menus', ['slug' => 'directorio', 'ambito' => 'sitio']);
    }

    public function test_rechaza_ruta_inexistente_en_el_registro_del_sitio(): void
    {
        $gestor = $this->gestor(['ver', 'crear']);
        $principal = MenuUbicacion::query()->where('codigo', 'principal')->value('id');

        $this->actingAs($gestor)->postJson('/api/v1/panel/menus', [
            'slug' => 'ruta-inventada',
            'etiqueta' => 'Inventada',
            'ruta' => '/esta-ruta-no-existe',
            'ambito' => 'sitio',
            'ubicacion_id' => $principal,
            'orden' => 11,
            'tipo' => 'interno',
        ])->assertUnprocessable()->assertJsonValidationErrors('ruta');
    }

    public function test_actualiza_y_retira_un_item(): void
    {
        $gestor = $this->gestor(['ver', 'editar', 'eliminar']);
        $menu = Menu::query()->where('slug', 'inicio')->firstOrFail();

        $this->actingAs($gestor)->patchJson("/api/v1/panel/menus/{$menu->id}", [
            'slug' => 'inicio',
            'etiqueta' => 'Inicio de la sede',
            'ruta' => '/',
            'ambito' => 'sitio',
            'ubicacion_id' => $menu->ubicacion_id,
            'orden' => 1,
            'tipo' => 'interno',
            'activo' => true,
            'en_sitemap' => true,
            'en_mapa_sitio' => true,
        ])->assertOk()->assertJsonPath('data.etiqueta', 'Inicio de la sede');

        $this->actingAs($gestor)->deleteJson("/api/v1/panel/menus/{$menu->id}", ['motivo_retiro' => 'Prueba'])
            ->assertOk();

        $this->assertNotNull(Menu::query()->find($menu->id)?->retirado_en);
        $this->assertSame(2, AuditLog::query()->where('recurso', 'menus')->count());
    }

    public function test_el_menu_publico_y_el_sitemap_ignoran_items_retirados(): void
    {
        $gestor = $this->gestor(['ver', 'editar']);
        $menu = Menu::query()->where('slug', 'inicio')->firstOrFail();
        $menu->update(['retirado_en' => now(), 'activo' => false]);

        $this->getJson('/api/v1/identidad/menu')->assertOk()->assertJsonMissing(['slug' => 'inicio']);
        $this->getJson('/api/v1/identidad/sitemap')->assertOk()->assertJsonMissing(['ruta' => '/']);
    }
}
