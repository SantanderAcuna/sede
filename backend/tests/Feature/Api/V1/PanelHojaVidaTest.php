<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\HojaVidaPublicada;
use App\Models\Persona;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PanelHojaVidaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_crea_lista_y_retira_una_hoja_de_vida(): void
    {
        $persona = new Persona;
        $persona->setAttribute('tipo_documento_id', (int) DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id'));
        $persona->numero_documento = '12345678';
        $persona->nombres_apellidos = 'Aspirante';
        $persona->fecha_publicacion = now();
        $persona->save();
        $usuario = User::factory()->create();
        $usuario->givePermissionTo(['hojasvida.ver', 'hojasvida.crear', 'hojasvida.eliminar']);

        $alta = $this->actingAs($usuario)->postJson('/api/v1/panel/hojas-vida', [
            'persona_id' => $persona->id,
            'cargo_aspirado' => 'Cargo',
            'correo_comentarios' => 'comentarios@santamarta.gov.co',
            'publicar' => true,
        ])->assertCreated();
        $uuid = $alta->json('data.uuid');
        $this->actingAs($usuario)->getJson('/api/v1/panel/hojas-vida')->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs(User::factory()->create())->getJson("/api/v1/panel/hojas-vida/{$uuid}")->assertForbidden();
        $this->actingAs($usuario)->getJson("/api/v1/panel/hojas-vida/{$uuid}")->assertOk()->assertJsonPath('data.cargo_aspirado', 'Cargo');
        $this->actingAs($usuario)->deleteJson("/api/v1/panel/hojas-vida/{$uuid}")->assertOk();
        $this->assertNotNull(HojaVidaPublicada::query()->firstOrFail()->fecha_retiro);
    }
}
