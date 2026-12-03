<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\Persona;
use App\Models\User;
use App\Models\Vinculacion;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * El documento de identidad es opcional, pero tipo y número van juntos o ninguno.
 *
 * Lo que se protege: que enviar solo una mitad a una persona que no tiene documento dé un 422 con su campo
 * (antes era un 500 por el CHECK de la base), que enviar las dos o ninguna funcione, y que a quien ya tiene
 * documento se le pueda seguir cambiando una mitad.
 */
final class DocumentoOpcionalServidorTest extends TestCase
{
    use RefreshDatabase;

    private User $gestor;

    private Dependencia $dependencia;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
        $this->gestor = User::factory()->create();
        $this->gestor->givePermissionTo(['servidores.ver', 'servidores.editar']);
        $entidad = Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía']);
        $this->dependencia = Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $entidad->id, 'nombre' => 'Despacho', 'nivel_jerarquia' => 1]);
    }

    private function tipo(): int
    {
        return (int) DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id');
    }

    private function persona(?string $documento): Persona
    {
        $persona = new Persona;
        $persona->nombres_apellidos = 'Persona de Prueba';
        if ($documento !== null) {
            $persona->setAttribute('tipo_documento_id', $this->tipo());
            $persona->numero_documento = $documento;
        }
        $persona->save();

        Vinculacion::create([
            'uuid' => (string) Str::uuid(),
            'persona_id' => $persona->id,
            'dependencia_id' => $this->dependencia->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'servidor_publico')->value('id'),
            'cargo' => 'Secretario',
            'desde' => '2025-01-01',
        ]);

        return $persona;
    }

    /**
     * @param  array<string, mixed>  $documento  Campos de documento a enviar.
     * @return TestResponse<Response>
     */
    private function editar(Persona $persona, array $documento): TestResponse
    {
        return $this->actingAs($this->gestor)->patchJson('/api/v1/panel/servidores/'.$persona->uuid, [
            'nombres_apellidos' => 'Persona de Prueba',
            'dependencia_id' => $this->dependencia->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'servidor_publico')->value('id'),
            'cargo' => 'Secretario',
            'desde' => '2025-01-01',
            ...$documento,
        ]);
    }

    public function test_sin_documento_se_puede_guardar_sin_enviar_ninguna_mitad(): void
    {
        $this->editar($this->persona(null), [])->assertOk();
    }

    public function test_sin_documento_enviar_solo_el_tipo_pide_el_numero(): void
    {
        $this->editar($this->persona(null), ['tipo_documento_id' => $this->tipo()])
            ->assertStatus(422)->assertJsonValidationErrors(['numero_documento']);
    }

    public function test_sin_documento_enviar_solo_el_numero_pide_el_tipo(): void
    {
        $this->editar($this->persona(null), ['numero_documento' => '123456'])
            ->assertStatus(422)->assertJsonValidationErrors(['tipo_documento_id']);
    }

    public function test_sin_documento_se_completa_enviando_las_dos_mitades(): void
    {
        $persona = $this->persona(null);

        $this->editar($persona, ['tipo_documento_id' => $this->tipo(), 'numero_documento' => '123456'])->assertOk();

        $this->assertSame('123456', $persona->refresh()->numero_documento);
        $this->assertSame($this->tipo(), $persona->tipo_documento_id);
    }

    public function test_con_documento_se_puede_cambiar_solo_el_numero_o_solo_el_tipo(): void
    {
        $persona = $this->persona('111');

        $this->editar($persona, ['numero_documento' => '222'])->assertOk();
        $this->assertSame('222', $persona->refresh()->numero_documento);

        $this->editar($persona, ['tipo_documento_id' => $this->tipo()])->assertOk();
    }

    public function test_con_documento_enviar_el_numero_vacio_lo_ignora_y_no_lo_borra(): void
    {
        $persona = $this->persona('111');

        $this->editar($persona, ['numero_documento' => null])->assertOk();
        $this->editar($persona, ['numero_documento' => '   '])->assertOk();

        $this->assertSame('111', $persona->refresh()->numero_documento);
    }

    public function test_sin_documento_con_tipo_y_numero_vacio_pide_el_numero(): void
    {
        $this->editar($this->persona(null), ['tipo_documento_id' => $this->tipo(), 'numero_documento' => ''])
            ->assertStatus(422)->assertJsonValidationErrors(['numero_documento']);
    }
}
