<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Entidad;
use App\Models\User;
use Database\Seeders\EntidadSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Entidades de la sede desde el panel: la raíz única y sus entes adscritos.
 */
final class PanelEntidadesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermissionSeeder::class, EntidadSeeder::class]);
    }

    /** @param list<string> $acciones */
    private function gestor(array $acciones): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(array_map(static fn (string $accion): string => "entidad.{$accion}", $acciones));

        return $usuario;
    }

    private function raiz(): Entidad
    {
        return Entidad::query()->whereNull('entidad_padre_id')->firstOrFail();
    }

    public function test_sin_sesion_es_401(): void
    {
        $this->getJson('/api/v1/panel/entidades')->assertUnauthorized();
        $this->getJson('/api/v1/panel/catalogos/referencias')->assertUnauthorized();
    }

    public function test_sin_permiso_es_403(): void
    {
        $sinPermiso = User::factory()->create();

        $this->actingAs($sinPermiso)->getJson('/api/v1/panel/entidades')->assertForbidden();
        $this->actingAs($sinPermiso)->postJson('/api/v1/panel/entidades', ['nombre' => 'X'])->assertForbidden();
    }

    public function test_lista_la_raiz_y_crea_un_ente_adscrito(): void
    {
        $gestor = $this->gestor(['ver', 'crear']);

        $listado = $this->actingAs($gestor)->getJson('/api/v1/panel/entidades');
        $listado->assertOk()->assertJsonPath('success', true)->assertJsonPath('meta.total', 1);

        $alta = $this->actingAs($gestor)->postJson('/api/v1/panel/entidades', [
            'nombre' => 'Instituto de Pruebas',
            'sigla' => 'IP',
            'nit' => '900.000.000-1',
            'mision' => 'Misión del ente adscrito.',
            'entidad_padre_id' => $this->raiz()->id,
        ]);

        $alta->assertCreated()->assertJsonPath('data.nombre', 'Instituto de Pruebas');
        $this->assertDatabaseHas('ent.entidad', ['nombre' => 'Instituto de Pruebas', 'entidad_padre_id' => $this->raiz()->id]);
    }

    public function test_no_permite_segunda_raiz(): void
    {
        $gestor = $this->gestor(['ver', 'crear']);

        $this->actingAs($gestor)->postJson('/api/v1/panel/entidades', [
            'nombre' => 'Otra raíz',
            'entidad_padre_id' => null,
        ])->assertUnprocessable()->assertJsonValidationErrors('entidad_padre_id');
    }

    public function test_no_permite_crear_bajo_un_ente_adscrito(): void
    {
        $gestor = $this->gestor(['ver', 'crear']);
        $hijo = Entidad::query()->create(['nombre' => 'Ente', 'entidad_padre_id' => $this->raiz()->id]);

        $this->actingAs($gestor)->postJson('/api/v1/panel/entidades', [
            'nombre' => 'Nieto',
            'entidad_padre_id' => $hijo->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('entidad_padre_id');
    }

    public function test_actualiza_y_retira_un_ente_adscrito(): void
    {
        $gestor = $this->gestor(['ver', 'editar']);
        $hijo = Entidad::query()->create(['nombre' => 'Ente', 'entidad_padre_id' => $this->raiz()->id]);

        $this->actingAs($gestor)->patchJson("/api/v1/panel/entidades/{$hijo->id}", [
            'nombre' => 'Ente actualizado',
            'mision' => 'Nueva misión.',
            'entidad_padre_id' => $this->raiz()->id,
        ])->assertOk()->assertJsonPath('data.nombre', 'Ente actualizado');

        $this->actingAs($gestor)->deleteJson("/api/v1/panel/entidades/{$hijo->id}", ['motivo_retiro' => 'Prueba'])
            ->assertOk();

        $this->assertDatabaseHas('ent.entidad', ['id' => $hijo->id, 'motivo_retiro' => 'Prueba']);
        $this->assertNotNull(Entidad::query()->find($hijo->id)?->retirado_en);
    }

    public function test_referencias_alimentan_los_selectores(): void
    {
        $gestor = $this->gestor(['ver']);

        $respuesta = $this->actingAs($gestor)->getJson('/api/v1/panel/catalogos/referencias');
        $respuesta->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tipos_contacto.0.id', fn (mixed $id): bool => is_int($id))
            ->assertJsonStructure([
                'data' => ['entidades', 'dependencias', 'tipos_contacto', 'sedes', 'departamentos', 'municipios'],
            ]);
    }
}
