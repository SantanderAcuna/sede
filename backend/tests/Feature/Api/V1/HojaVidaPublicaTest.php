<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\HojaVidaPublicada;
use App\Models\Persona;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class HojaVidaPublicaTest extends TestCase
{
    use RefreshDatabase;

    public function test_solo_publica_hojas_vigentes_y_no_expone_documento(): void
    {
        $persona = new Persona;
        $persona->setAttribute('tipo_documento_id', (int) DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id'));
        $persona->numero_documento = '12345678';
        $persona->nombres_apellidos = 'Aspirante de Prueba';
        $persona->fecha_publicacion = now();
        $persona->save();
        HojaVidaPublicada::create(['uuid' => (string) Str::uuid(), 'persona_id' => $persona->id, 'cargo_aspirado' => 'Cargo', 'proceso' => 'Concurso', 'correo_comentarios' => 'comentarios@santamarta.gov.co', 'fecha_publicacion' => now()]);

        $respuesta = $this->getJson('/api/v1/hojas-vida')->assertOk()->assertJsonPath('meta.total', 1);
        $this->assertStringNotContainsString('12345678', (string) json_encode($respuesta->json()));
        $this->assertStringNotContainsString('documento_identidad', (string) json_encode($respuesta->json()));
    }
}
