<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\EscalaSalarial;
use App\Models\Persona;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PanelServidorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    /** @param list<string> $acciones */
    private function gestor(array $acciones): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(array_map(static fn (string $a): string => "servidores.{$a}", $acciones));

        return $usuario;
    }

    /** @return array<string, mixed> */
    private function datos(): array
    {
        $entidad = Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía']);
        $dependencia = Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $entidad->id, 'nombre' => 'Dependencia', 'nivel_jerarquia' => 1]);
        $escala = EscalaSalarial::create(['uuid' => (string) Str::uuid(), 'codigo' => 'E1', 'grado' => '01', 'categoria' => 'Profesional', 'valor' => 100, 'fecha_publicacion' => now()]);

        return [
            'tipo_documento_id' => DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id'),
            'numero_documento' => '12345678',
            'nombres_apellidos' => 'Persona de Prueba',
            'dependencia_id' => $dependencia->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'servidor_publico')->value('id'),
            'cargo' => 'Profesional',
            'escala_salarial_id' => $escala->id,
            'desde' => now()->subYear()->toDateString(),
            'publicar' => true,
        ];
    }

    public function test_sin_permiso_403_y_con_permiso_crea_y_lista(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/v1/panel/servidores')->assertForbidden();
        $gestor = $this->gestor(['ver', 'crear']);

        $alta = $this->actingAs($gestor)->postJson('/api/v1/panel/servidores', $this->datos());
        $alta->assertCreated()->assertJsonPath('data.nombres_apellidos', 'Persona de Prueba');
        $this->assertSame(1, Persona::query()->count());
        $this->actingAs($gestor)->getJson('/api/v1/panel/servidores')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_actualiza_y_retira(): void
    {
        $gestor = $this->gestor(['ver', 'crear', 'editar', 'eliminar']);
        $datos = $this->datos();
        $this->actingAs($gestor)->postJson('/api/v1/panel/servidores', $datos)->assertCreated();
        $persona = Persona::query()->firstOrFail();
        $datos['nombres_apellidos'] = 'Nombre Actualizado';
        $this->actingAs($gestor)->patchJson("/api/v1/panel/servidores/{$persona->uuid}", $datos)
            ->assertOk()->assertJsonPath('data.nombres_apellidos', 'Nombre Actualizado');
        $this->actingAs($gestor)->deleteJson("/api/v1/panel/servidores/{$persona->uuid}", ['motivo_retiro' => 'Prueba'])->assertOk();
        $this->assertNotNull(Persona::query()->firstOrFail()->retirado_en);
    }

    public function test_formacion_y_experiencia_viajan_en_el_listado_y_omitirlas_las_conserva(): void
    {
        $gestor = $this->gestor(['ver', 'crear', 'editar']);
        $datos = $this->datos();
        $nivel = DB::table('ref.niveles_educativos')->value('id');
        $datos['formaciones'] = [['nivel_educativo_id' => $nivel, 'titulo' => 'Ingeniería', 'institucion' => 'U', 'anio' => 2015]];
        $datos['experiencias'] = [['entidad' => 'Alcaldía', 'cargo' => 'Asesor', 'desde' => '2010-01-01', 'hasta' => '2012-01-01']];
        $this->actingAs($gestor)->postJson('/api/v1/panel/servidores', $datos)->assertCreated();

        $lista = $this->actingAs($gestor)->getJson('/api/v1/panel/servidores')->assertOk();
        $lista->assertJsonPath('data.0.formaciones.0.titulo', 'Ingeniería')
            ->assertJsonPath('data.0.formaciones.0.anio', 2015)
            ->assertJsonPath('data.0.experiencias.0.cargo', 'Asesor');

        // Sin las claves, la edición no toca lo que ya hay.
        $persona = Persona::query()->firstOrFail();
        unset($datos['formaciones'], $datos['experiencias']);
        $datos['cargo'] = 'Otro cargo';
        $this->actingAs($gestor)->patchJson("/api/v1/panel/servidores/{$persona->uuid}", $datos)->assertOk();
        $this->assertSame(1, $persona->formaciones()->count());
        $this->assertSame(1, $persona->experiencias()->count());

        // Con lista vacía, las quita; una fila sin nivel se rechaza.
        $datos['formaciones'] = [];
        $this->actingAs($gestor)->patchJson("/api/v1/panel/servidores/{$persona->uuid}", $datos)->assertOk();
        $this->assertSame(0, $persona->formaciones()->count());
        $datos['formaciones'] = [['nivel_educativo_id' => null, 'titulo' => 'X']];
        $this->actingAs($gestor)->patchJson("/api/v1/panel/servidores/{$persona->uuid}", $datos)
            ->assertUnprocessable()->assertJsonValidationErrors(['formaciones.0.nivel_educativo_id']);
    }

    public function test_obtiene_un_servidor_por_uuid_con_sus_listas_y_exige_permiso(): void
    {
        $gestor = $this->gestor(['ver', 'crear']);
        $datos = $this->datos();
        $nivel = DB::table('ref.niveles_educativos')->value('id');
        $datos['formaciones'] = [['nivel_educativo_id' => $nivel, 'titulo' => 'Ingeniería']];
        $this->actingAs($gestor)->postJson('/api/v1/panel/servidores', $datos)->assertCreated();
        $persona = Persona::query()->firstOrFail();

        $this->actingAs($gestor)->getJson("/api/v1/panel/servidores/{$persona->uuid}")
            ->assertOk()
            ->assertJsonPath('data.uuid', $persona->uuid)
            ->assertJsonPath('data.formaciones.0.titulo', 'Ingeniería')
            ->assertJsonPath('data.vinculacion.cargo', 'Profesional');
        $this->actingAs(User::factory()->create())->getJson("/api/v1/panel/servidores/{$persona->uuid}")->assertForbidden();
        $this->actingAs($gestor)->getJson('/api/v1/panel/servidores/'.Str::uuid())->assertNotFound();
    }
}
