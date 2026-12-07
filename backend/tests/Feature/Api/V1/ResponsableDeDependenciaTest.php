<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\Persona;
use App\Models\User;
use App\Models\Vinculacion;
use App\Services\ResponsableDeDependencia;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ResponsablesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * El responsable de una dependencia es un servidor del directorio.
 *
 * Lo que se protege: que el responsable que una dependencia nombra quede registrado como servidor sin
 * inventar su documento; que haya a lo sumo uno vigente por dependencia (lo exige la base); que editar
 * la dependencia o el servidor deje a ambos de acuerdo; y que quitar o mover al responsable no deje un
 * nombre publicado que ya no dirige nada.
 */
final class ResponsableDeDependenciaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    /** @param  array<string, mixed>  $extra  Atributos adicionales de la dependencia. */
    private function dependencia(string $nombre, array $extra = []): Dependencia
    {
        $entidad = Entidad::query()->first() ?? Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía Distrital de Santa Marta']);

        return Dependencia::create([
            'uuid' => (string) Str::uuid(),
            'entidad_id' => $entidad->id,
            'nombre' => $nombre,
            'nivel_jerarquia' => 1,
            'fecha_publicacion' => now(),
            ...$extra,
        ]);
    }

    private function servicio(): ResponsableDeDependencia
    {
        return app(ResponsableDeDependencia::class);
    }

    private function gestor(): User
    {
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(['servidores.ver', 'servidores.crear', 'servidores.editar', 'servidores.eliminar', 'dependencias.ver', 'dependencias.editar']);

        return $usuario;
    }

    /**
     * @param  array<string, mixed>  $extra  Campos que reemplazan a los del cuerpo base.
     * @return array<string, mixed>
     */
    private function cuerpoDeServidor(Dependencia $dependencia, array $extra = []): array
    {
        return [
            'tipo_documento_id' => DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id'),
            'numero_documento' => '99887766',
            'nombres_apellidos' => 'Ana Prueba',
            'dependencia_id' => $dependencia->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'servidor_publico')->value('id'),
            'cargo' => 'Secretaria de Prueba',
            'desde' => now()->subMonth()->toDateString(),
            'publicar' => true,
            ...$extra,
        ];
    }

    public function test_el_responsable_nombrado_por_la_dependencia_queda_como_servidor_sin_documento(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno', ['responsable_nombre' => 'Luz Duarte', 'responsable_cargo' => 'Secretario']);

        $this->assertTrue($this->servicio()->asegurar($gobierno));

        $vinculo = $gobierno->responsableVinculacion()->with('persona')->firstOrFail();
        $this->assertNotNull($vinculo);
        $this->assertSame('Luz Duarte', $vinculo->persona->nombres_apellidos);
        $this->assertSame('Secretario', $vinculo->cargo);
        $this->assertTrue($vinculo->es_responsable);
        $this->assertNotNull($vinculo->persona->fecha_publicacion);
        $this->assertNull($vinculo->persona->tipo_documento_id, 'El documento no se inventa.');
        $this->assertNull($vinculo->persona->numero_documento);
    }

    public function test_asegurar_es_idempotente_y_no_pisa_lo_editado(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno', ['responsable_nombre' => 'Luz Duarte', 'responsable_cargo' => 'Secretario']);
        $this->servicio()->asegurar($gobierno);
        $vinculo = $gobierno->responsableVinculacion()->firstOrFail();
        $vinculo->update(['cargo' => 'Secretaria de Gobierno (editado)']);

        $this->assertFalse($this->servicio()->asegurar($gobierno));

        $this->assertSame(1, Persona::query()->count());
        $this->assertSame('Secretaria de Gobierno (editado)', $vinculo->refresh()->cargo);
    }

    public function test_la_dependencia_sin_responsable_no_crea_servidores(): void
    {
        $this->dependencia('Despacho del Alcalde');
        $this->dependencia('Con espacios', ['responsable_nombre' => '   ']);

        $this->seed(ResponsablesSeeder::class);

        $this->assertSame(0, Persona::query()->count());
    }

    public function test_la_base_impide_dos_responsables_vigentes_en_la_misma_dependencia(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno', ['responsable_nombre' => 'Luz Duarte']);
        $this->servicio()->asegurar($gobierno);
        $otra = Persona::create(['nombres_apellidos' => 'Otra Persona', 'fecha_publicacion' => now()]);

        $this->expectException(QueryException::class);
        Vinculacion::create([
            'uuid' => (string) Str::uuid(),
            'persona_id' => $otra->id,
            'dependencia_id' => $gobierno->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'servidor_publico')->value('id'),
            'cargo' => 'Secretaria',
            'desde' => now()->toDateString(),
            'es_responsable' => true,
        ]);
    }

    public function test_la_base_exige_que_el_documento_vaya_completo_o_ausente(): void
    {
        $this->expectException(QueryException::class);

        Persona::create([
            'nombres_apellidos' => 'Solo Tipo',
            'tipo_documento_id' => DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id'),
        ]);
    }

    public function test_marcar_a_un_servidor_como_responsable_actualiza_la_dependencia_y_desmarca_al_anterior(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno', ['responsable_nombre' => 'Luz Duarte', 'responsable_cargo' => 'Secretario']);
        $this->servicio()->asegurar($gobierno);
        $anterior = $gobierno->responsableVinculacion()->firstOrFail();

        $respuesta = $this->actingAs($this->gestor())->postJson('/api/v1/panel/servidores', $this->cuerpoDeServidor($gobierno, ['es_responsable' => true]))->assertCreated();

        $respuesta->assertJsonPath('data.es_responsable', true)->assertJsonPath('data.perfil', 'secretario');
        $gobierno->refresh();
        $this->assertSame('Ana Prueba', $gobierno->responsable_nombre);
        $this->assertSame('Secretaria de Prueba', $gobierno->responsable_cargo);
        $this->assertFalse($anterior->refresh()->es_responsable, 'Solo hay un responsable vigente.');
        $this->assertSame(1, Vinculacion::query()->where('dependencia_id', $gobierno->id)->where('es_responsable', true)->count());
    }

    public function test_editar_la_dependencia_actualiza_al_servidor_responsable(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno', ['responsable_nombre' => 'Luz Duarte', 'responsable_cargo' => 'Secretario']);
        $this->servicio()->asegurar($gobierno);

        $this->actingAs($this->gestor())->patchJson('/api/v1/panel/catalogos/dependencias/'.$gobierno->id, [
            'nombre' => 'Secretaría de Gobierno',
            'entidad_id' => $gobierno->entidad_id,
            'orden' => 1,
            'responsable_nombre' => 'Luz Alejandra Duarte Rivas',
            'responsable_cargo' => 'Secretaria de Gobierno',
        ])->assertOk();

        $vinculo = $gobierno->responsableVinculacion()->with('persona')->firstOrFail();
        $this->assertSame('Luz Alejandra Duarte Rivas', $vinculo->persona->nombres_apellidos);
        $this->assertSame('Secretaria de Gobierno', $vinculo->cargo);
        $this->assertSame(1, Persona::query()->count(), 'Se actualiza al servidor, no se crea otro.');
    }

    public function test_vaciar_el_responsable_de_la_dependencia_lo_desmarca_pero_deja_al_servidor(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno', ['responsable_nombre' => 'Luz Duarte']);
        $this->servicio()->asegurar($gobierno);

        $this->actingAs($this->gestor())->patchJson('/api/v1/panel/catalogos/dependencias/'.$gobierno->id, [
            'nombre' => 'Secretaría de Gobierno',
            'entidad_id' => $gobierno->entidad_id,
            'orden' => 1,
            'responsable_nombre' => null,
        ])->assertOk();

        $this->assertNull($gobierno->responsableVinculacion()->first());
        $this->assertSame(1, Persona::query()->count());
    }

    public function test_retirar_al_servidor_responsable_deja_a_la_dependencia_sin_responsable_publicado(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno', ['responsable_nombre' => 'Luz Duarte', 'responsable_cargo' => 'Secretario']);
        $this->servicio()->asegurar($gobierno);
        $persona = $gobierno->responsableVinculacion()->firstOrFail()->persona;

        $this->actingAs($this->gestor())->deleteJson('/api/v1/panel/servidores/'.$persona->uuid, ['motivo_retiro' => 'Renuncia'])->assertOk();

        $gobierno->refresh();
        $this->assertNull($gobierno->responsable_nombre);
        $this->assertNull($gobierno->responsable_cargo);
        $this->getJson('/api/v1/funcionarios')->assertJsonPath('meta.total', 0);
    }

    public function test_mover_al_responsable_a_otra_dependencia_libera_la_anterior(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno', ['responsable_nombre' => 'Luz Duarte', 'responsable_cargo' => 'Secretario']);
        $cultura = $this->dependencia('Secretaría de Cultura');
        $this->servicio()->asegurar($gobierno);
        $persona = $gobierno->responsableVinculacion()->firstOrFail()->persona;

        $this->actingAs($this->gestor())->patchJson('/api/v1/panel/servidores/'.$persona->uuid, $this->cuerpoDeServidor($cultura, [
            'nombres_apellidos' => 'Luz Duarte',
            'cargo' => 'Secretario',
            'es_responsable' => true,
        ]))->assertOk();

        $this->assertNull($gobierno->refresh()->responsable_nombre, 'La dependencia que dejó queda sin responsable.');
        $this->assertSame('Luz Duarte', $cultura->refresh()->responsable_nombre);
    }

    public function test_se_puede_editar_un_servidor_sin_documento_sin_exigirlo(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno', ['responsable_nombre' => 'Luz Duarte', 'responsable_cargo' => 'Secretario']);
        $this->servicio()->asegurar($gobierno);
        $persona = $gobierno->responsableVinculacion()->firstOrFail()->persona;
        $cuerpo = $this->cuerpoDeServidor($gobierno, ['nombres_apellidos' => 'Luz Duarte', 'cargo' => 'Secretaria de Gobierno']);
        unset($cuerpo['tipo_documento_id'], $cuerpo['numero_documento']);

        $this->actingAs($this->gestor())->patchJson('/api/v1/panel/servidores/'.$persona->uuid, $cuerpo)->assertOk();

        $this->assertNull($persona->refresh()->tipo_documento_id);
        $this->assertSame('Secretaria de Gobierno', $gobierno->refresh()->responsable_cargo);
    }

    public function test_crear_un_servidor_nuevo_sigue_exigiendo_el_documento(): void
    {
        $gobierno = $this->dependencia('Secretaría de Gobierno');
        $cuerpo = $this->cuerpoDeServidor($gobierno);
        unset($cuerpo['tipo_documento_id'], $cuerpo['numero_documento']);

        $this->actingAs($this->gestor())->postJson('/api/v1/panel/servidores', $cuerpo)
            ->assertStatus(422)->assertJsonValidationErrors(['tipo_documento_id', 'numero_documento']);
    }

    public function test_el_directorio_publico_marca_quien_dirige_y_el_perfil_sale_del_cargo(): void
    {
        $this->servicio()->asegurar($this->dependencia('Despacho del Alcalde', ['responsable_nombre' => 'Carlos Pinedo', 'responsable_cargo' => 'Alcalde Distrital']));
        $this->servicio()->asegurar($this->dependencia('Secretaría de Gobierno', ['responsable_nombre' => 'Luz Duarte', 'responsable_cargo' => 'Secretario']));

        $respuesta = $this->getJson('/api/v1/funcionarios')->assertOk();

        $this->assertSame(['alcalde', 'secretario'], array_column($respuesta->json('data'), 'perfil'));
        $this->assertSame([true, true], array_column($respuesta->json('data'), 'es_responsable'));
        $this->getJson('/api/v1/funcionarios?perfil=alcalde&responsable=1')->assertJsonPath('meta.total', 1);
    }
}
