<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\User;
use App\Models\VinculacionContrato;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ContratoServidorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_guarda_contrato_y_lo_publica_sin_datos_sensibles(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(['servidores.ver', 'servidores.crear', 'servidores.editar', 'servidores.eliminar']);
        $entidad = Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía']);
        $dependencia = Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $entidad->id, 'nombre' => 'Dependencia', 'nivel_jerarquia' => 1]);
        $alta = $this->actingAs($usuario)->postJson('/api/v1/panel/servidores', [
            'tipo_documento_id' => DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id'),
            'numero_documento' => '12345678',
            'nombres_apellidos' => 'Contratista de Prueba',
            'dependencia_id' => $dependencia->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'contratista_prestacion_servicios')->value('id'),
            'cargo' => 'Contratista',
            'desde' => now()->subMonth()->toDateString(),
            'publicar' => true,
        ])->assertCreated();
        $uuid = $alta->json('data.uuid');

        $this->actingAs(User::factory()->create())
            ->patchJson("/api/v1/panel/servidores/{$uuid}/contrato", [
                'objeto' => 'Sin permiso',
                'fecha_inicio' => '2026-01-01',
            ])
            ->assertForbidden();

        $this->actingAs($usuario)->patchJson("/api/v1/panel/servidores/{$uuid}/contrato", [
            'objeto' => 'Prestación de servicios profesionales',
            'valor_total' => 12000000,
            'fecha_inicio' => '2026-01-02',
            'fecha_fin' => '2026-12-31',
            'publicar' => true,
        ])->assertOk();

        $this->actingAs($usuario)->patchJson("/api/v1/panel/servidores/{$uuid}/contrato", [
            'objeto' => 'Prestación de servicios actualizada',
            'valor_total' => 15000000,
            'fecha_inicio' => '2026-01-02',
            'fecha_fin' => '2026-06-30',
            'publicar' => true,
        ])->assertOk();

        $this->assertSame(1, VinculacionContrato::query()->count());
        $this->actingAs($usuario)->getJson("/api/v1/panel/servidores/{$uuid}/contrato")
            ->assertOk()->assertJsonPath('data.objeto', 'Prestación de servicios actualizada');

        $publica = $this->getJson("/api/v1/servidores/{$uuid}")->assertOk();
        $this->assertSame('Prestación de servicios actualizada', $publica->json('data.contrato.objeto'));
        $this->assertStringNotContainsString('12345678', (string) json_encode($publica->json()));
        $this->assertStringNotContainsString('numero_documento', (string) json_encode($publica->json()));

        // El retiro es lógico y exige motivo.
        $this->actingAs($usuario)->deleteJson("/api/v1/panel/servidores/{$uuid}/contrato")
            ->assertUnprocessable()->assertJsonValidationErrors(['motivo_retiro']);
        $this->assertNull(VinculacionContrato::query()->firstOrFail()->retirado_en);

        $this->actingAs($usuario)->deleteJson("/api/v1/panel/servidores/{$uuid}/contrato", ['motivo_retiro' => 'Cargado por error'])->assertOk();
        $contrato = VinculacionContrato::query()->firstOrFail();
        $this->assertNotNull($contrato->retirado_en);
        $this->assertSame('Cargado por error', $contrato->motivo_retiro);
        // El registro se conserva, pero deja de publicarse.
        $this->assertSame(1, VinculacionContrato::query()->count());
        $this->assertNull($this->getJson("/api/v1/servidores/{$uuid}")->assertOk()->json('data.contrato'));
    }

    /**
     * Las fechas de calendario salen como `YYYY-MM-DD`, como declara el contrato (`format: date`).
     *
     * El panel las pone tal cual en un `<input type="date">`, que solo acepta ese formato. Con
     * `2026-01-01T00:00:00.000000Z` el campo «Desde» (obligatorio) quedaba vacío y el navegador
     * no dejaba guardar el servidor. El servidor sin contrato responde 200 con `data: null`.
     */
    public function test_las_fechas_del_panel_salen_como_fecha_de_calendario(): void
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(['servidores.ver', 'servidores.crear', 'servidores.editar']);
        $entidad = Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía']);
        $dependencia = Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $entidad->id, 'nombre' => 'Dependencia', 'nivel_jerarquia' => 1]);
        $alta = $this->actingAs($usuario)->postJson('/api/v1/panel/servidores', [
            'tipo_documento_id' => DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id'),
            'numero_documento' => '87654321',
            'nombres_apellidos' => 'Servidora de Planta',
            'dependencia_id' => $dependencia->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'contratista_prestacion_servicios')->value('id'),
            'cargo' => 'Profesional',
            'desde' => '2026-01-01',
            'hasta' => '2026-12-31',
            'publicar' => true,
        ])->assertCreated()
            ->assertJsonPath('data.vinculacion.desde', '2026-01-01')
            ->assertJsonPath('data.vinculacion.hasta', '2026-12-31');
        $uuid = $alta->json('data.uuid');

        // Sin contrato todavía: no es un error, es la ficha de cualquier servidor de planta.
        $this->actingAs($usuario)->getJson("/api/v1/panel/servidores/{$uuid}/contrato")
            ->assertOk()->assertJsonPath('success', true)->assertJsonPath('data', null);

        $this->actingAs($usuario)->getJson("/api/v1/panel/servidores/{$uuid}")
            ->assertOk()
            ->assertJsonPath('data.vinculacion.desde', '2026-01-01')
            ->assertJsonPath('data.vinculacion.hasta', '2026-12-31');

        $this->actingAs($usuario)->patchJson("/api/v1/panel/servidores/{$uuid}/contrato", [
            'objeto' => 'Apoyo a la gestión',
            'fecha_inicio' => '2026-02-01',
            'fecha_fin' => '2026-07-31',
        ])->assertOk()
            ->assertJsonPath('data.fecha_inicio', '2026-02-01')
            ->assertJsonPath('data.fecha_fin', '2026-07-31');

        $this->actingAs($usuario)->getJson("/api/v1/panel/servidores/{$uuid}/contrato")
            ->assertOk()
            ->assertJsonPath('data.fecha_inicio', '2026-02-01')
            ->assertJsonPath('data.fecha_fin', '2026-07-31');
    }
}
