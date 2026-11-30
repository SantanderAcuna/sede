<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\AuditLog;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\Sede;
use App\Models\TipoContacto;
use App\Models\User;
use App\Support\Acceso\CatalogoPermisos;
use Database\Seeders\EntidadSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 1: gestión de dependencias, contactos y sedes desde el panel.
 *
 * Lo que se protege: sin sesión no se entra (401); con sesión pero sin permiso
 * tampoco (403); y con el permiso del módulo se puede listar, crear y actualizar.
 */
final class CatalogosPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermissionSeeder::class, EntidadSeeder::class]);
    }

    private function gestor(string $modulo): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(CatalogoPermisos::de($modulo));

        return $usuario;
    }

    private function entidadId(): int
    {
        return (int) Entidad::query()->value('id');
    }

    public function test_sin_sesion_es_401(): void
    {
        $this->getJson('/api/v1/panel/catalogos/dependencias')->assertUnauthorized();
        $this->getJson('/api/v1/panel/catalogos/contactos')->assertUnauthorized();
        $this->getJson('/api/v1/panel/catalogos/sedes')->assertUnauthorized();
    }

    public function test_sin_permiso_es_403(): void
    {
        $sinPermiso = User::factory()->create();

        $this->actingAs($sinPermiso)->getJson('/api/v1/panel/catalogos/dependencias')->assertForbidden();
        $this->actingAs($sinPermiso)->getJson('/api/v1/panel/catalogos/contactos')->assertForbidden();
        $this->actingAs($sinPermiso)->getJson('/api/v1/panel/catalogos/sedes')->assertForbidden();
    }

    public function test_dependencias_se_listan_crean_y_actualizan(): void
    {
        $gestor = $this->gestor('dependencias');

        $listado = $this->actingAs($gestor)->getJson('/api/v1/panel/catalogos/dependencias');
        $listado->assertOk()->assertJsonPath('success', true)->assertJsonPath('meta.total', 13);

        $alta = $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => 'Dirección de Pruebas',
            'entidad_id' => $this->entidadId(),
            'nivel_jerarquia' => 2,
            'orden' => 300,
            'correo' => 'pruebas@santamarta.gov.co',
        ]);
        $alta->assertCreated()->assertJsonPath('data.nombre', 'Dirección de Pruebas');

        $id = (int) $alta->json('data.id');
        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/dependencias/{$id}", [
            'nombre' => 'Dirección de Pruebas (editada)',
            'entidad_id' => $this->entidadId(),
            'nivel_jerarquia' => 2,
            'orden' => 301,
        ])->assertOk()->assertJsonPath('data.nombre', 'Dirección de Pruebas (editada)');
    }

    public function test_contactos_se_listan_y_crean(): void
    {
        $gestor = $this->gestor('contactos');

        $this->actingAs($gestor)->getJson('/api/v1/panel/catalogos/contactos')
            ->assertOk()->assertJsonPath('success', true);

        $tipo = TipoContacto::query()->where('codigo', 'correo')->value('id');

        $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/contactos', [
            'tipo_contacto_id' => $tipo,
            'valor' => 'nuevo@santamarta.gov.co',
            'canal' => 'atencion',
        ])->assertCreated()->assertJsonPath('data.valor', 'nuevo@santamarta.gov.co');
    }

    public function test_sedes_se_listan_y_actualizan(): void
    {
        $gestor = $this->gestor('sedes');

        $listado = $this->actingAs($gestor)->getJson('/api/v1/panel/catalogos/sedes');
        $listado->assertOk()->assertJsonPath('success', true);

        $sede = Sede::query()->firstOrFail();

        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/sedes/{$sede->id}", [
            'entidad_id' => $this->entidadId(),
            'direccion' => 'Calle 15 No. 3-50',
            'telefono' => '(+57) 605 000 0000',
        ])->assertOk()->assertJsonPath('data.direccion', 'Calle 15 No. 3-50');
    }

    public function test_retiro_logico_de_un_catalogo(): void
    {
        $gestor = $this->gestor('dependencias');

        $dependencia = Dependencia::query()->firstOrFail();

        $this->actingAs($gestor)
            ->deleteJson("/api/v1/panel/catalogos/dependencias/{$dependencia->id}", ['motivo_retiro' => 'Duplicada'])
            ->assertOk()
            ->assertJsonPath('data.nombre', $dependencia->nombre);

        $retirada = $dependencia->fresh();
        $this->assertNotNull($retirada);
        $this->assertNotNull($retirada->retirado_en);
        $this->assertSame('Duplicada', $retirada->motivo_retiro);

        $listado = $this->actingAs($gestor)->getJson('/api/v1/panel/catalogos/dependencias');
        $listado->assertOk()->assertJsonPath('meta.total', 12);
    }

    public function test_el_retiro_exige_permiso_de_eliminar(): void
    {
        $soloVer = User::factory()->create();
        $soloVer->givePermissionTo('dependencias.ver');

        $dependencia = Dependencia::query()->firstOrFail();

        $this->actingAs($soloVer)
            ->deleteJson("/api/v1/panel/catalogos/dependencias/{$dependencia->id}")
            ->assertForbidden();
    }

    public function test_la_entidad_puede_retirarse_sin_borrarse(): void
    {
        $gestor = $this->gestor('entidad');

        $this->actingAs($gestor)
            ->deleteJson('/api/v1/panel/entidad', ['motivo_retiro' => 'Fusión de entidades'])
            ->assertOk();

        $entidad = Entidad::query()->firstOrFail();
        $this->assertNotNull($entidad->retirado_en);
        $this->assertSame('Fusión de entidades', $entidad->motivo_retiro);
    }

    public function test_las_escrituras_de_catalogos_quedan_auditadas(): void
    {
        $gestor = $this->gestor('dependencias');

        $alta = $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => 'Dependencia auditada',
            'entidad_id' => $this->entidadId(),
            'nivel_jerarquia' => 1,
            'orden' => 400,
        ])->assertCreated();

        $this->assertDatabaseHas('audit_log', [
            'accion' => 'creado',
            'recurso' => 'dependencias',
            'recurso_id' => (int) $alta->json('data.id'),
            'causer_id' => $gestor->id,
        ]);

        $id = (int) $alta->json('data.id');
        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/dependencias/{$id}", [
            'nombre' => 'Dependencia auditada (editada)',
            'entidad_id' => $this->entidadId(),
            'nivel_jerarquia' => 1,
            'orden' => 401,
        ])->assertOk();

        $this->assertSame(2, AuditLog::query()->where('recurso', 'dependencias')->count());
    }

    public function test_la_dependencia_exige_entidad(): void
    {
        $gestor = $this->gestor('dependencias');

        $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => 'Sin entidad',
            'nivel_jerarquia' => 1,
            'orden' => 1,
        ])->assertStatus(422);

        // El NOT NULL de la base queda diferido a la migración de datos de staging (T12);
        // la API ya rechaza la creación sin entidad.
    }

    public function test_validacion_422(): void
    {
        $gestor = $this->gestor('dependencias');

        $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/dependencias', [
            'nombre' => '',
            'nivel_jerarquia' => 9,
        ])->assertStatus(422)->assertJsonPath('success', false);
    }

    public function test_sede_con_horarios_se_crea_y_actualiza(): void
    {
        $gestor = $this->gestor('sedes');

        $alta = $this->actingAs($gestor)->postJson('/api/v1/panel/catalogos/sedes', [
            'entidad_id' => $this->entidadId(),
            'nombre' => 'Sede de prueba',
            'direccion' => 'Calle de prueba 1',
            'horarios' => [
                ['dia_semana' => 1, 'hora_inicio' => '08:00', 'hora_fin' => '12:00'],
                ['dia_semana' => 3, 'hora_inicio' => '14:00', 'hora_fin' => '18:00'],
            ],
        ]);

        $alta->assertCreated()
            ->assertJsonPath('data.nombre', 'Sede de prueba')
            ->assertJsonCount(2, 'data.horarios');

        $id = (int) $alta->json('data.id');

        $this->actingAs($gestor)->patchJson("/api/v1/panel/catalogos/sedes/{$id}", [
            'entidad_id' => $this->entidadId(),
            'direccion' => 'Calle de prueba 2',
            'horarios' => [['dia_semana' => 5, 'hora_inicio' => '09:00', 'hora_fin' => '11:00']],
        ])->assertOk()->assertJsonCount(1, 'data.horarios');
    }
}
