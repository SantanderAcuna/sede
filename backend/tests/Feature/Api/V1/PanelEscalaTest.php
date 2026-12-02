<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\EscalaSalarial;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PanelEscalaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_crea_lista_y_actualiza_una_escala(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(['escalas.ver', 'escalas.crear', 'escalas.editar']);
        $alta = $this->actingAs($usuario)->postJson('/api/v1/panel/escalas', ['codigo' => 'E1', 'categoria' => 'Profesional', 'grado' => '01', 'valor' => 1000, 'publicar' => true])->assertCreated();
        $id = (int) $alta->json('data.id');
        $this->actingAs($usuario)->getJson('/api/v1/panel/escalas')->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($usuario)->patchJson("/api/v1/panel/escalas/{$id}", ['codigo' => 'E1', 'categoria' => 'Directivo', 'grado' => '02', 'valor' => 2000, 'publicar' => true])->assertOk();
        $this->assertSame('Directivo', EscalaSalarial::query()->firstOrFail()->categoria);
    }

    public function test_obtiene_una_escala_por_id_y_exige_permiso(): void
    {
        $escala = EscalaSalarial::create(['uuid' => (string) Str::uuid(), 'codigo' => 'E1', 'categoria' => 'Profesional', 'grado' => '01', 'valor' => 1000, 'fecha_publicacion' => now()]);
        $this->actingAs(User::factory()->create())->getJson("/api/v1/panel/escalas/{$escala->id}")->assertForbidden();
        $usuario = User::factory()->create();
        $usuario->givePermissionTo('escalas.ver');
        $this->actingAs($usuario)->getJson("/api/v1/panel/escalas/{$escala->id}")->assertOk()->assertJsonPath('data.codigo', 'E1');
        $this->actingAs($usuario)->getJson('/api/v1/panel/escalas/999999')->assertNotFound();
    }

    public function test_sin_permiso_403(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/v1/panel/escalas')->assertForbidden();
    }
}
