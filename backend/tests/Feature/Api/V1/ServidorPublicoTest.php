<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\EscalaSalarial;
use App\Models\Persona;
use App\Models\Vinculacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ServidorPublicoTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Persona, 1: Vinculacion} */
    private function crearServidor(bool $publicado = true): array
    {
        $entidad = Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía Distrital de Santa Marta']);
        $persona = new Persona;
        $persona->setAttribute('tipo_documento_id', (int) DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id'));
        $persona->numero_documento = '12345678';
        $persona->nombres_apellidos = 'Persona de Prueba';
        $persona->es_pep = true;
        $persona->fecha_publicacion = $publicado ? now() : null;
        $persona->save();

        $dependencia = Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $entidad->id, 'nombre' => 'Dependencia de Prueba', 'nivel_jerarquia' => 1, 'fecha_publicacion' => now()]);
        $escala = EscalaSalarial::create(['uuid' => (string) Str::uuid(), 'codigo' => 'E1', 'grado' => '01', 'categoria' => 'Profesional', 'valor' => 1000, 'fecha_publicacion' => now()]);
        $vinculacion = Vinculacion::create([
            'uuid' => (string) Str::uuid(),
            'persona_id' => $persona->id,
            'dependencia_id' => $dependencia->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'servidor_publico')->value('id'),
            'cargo' => 'Profesional universitario',
            'desde' => now()->subYear()->toDateString(),
            'escala_salarial_id' => $escala->id,
            'fecha_publicacion' => $publicado ? now() : null,
        ]);

        return [$persona, $vinculacion];
    }

    public function test_el_directorio_solo_devuelve_datos_publicos_y_paginados(): void
    {
        [$persona] = $this->crearServidor();
        $respuesta = $this->getJson('/api/v1/servidores?per_page=10');
        $respuesta->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('data.0.nombres_apellidos', 'Persona de Prueba')
            ->assertJsonPath('meta.total', 1);

        $json = $respuesta->json();
        $this->assertStringNotContainsString('12345678', (string) json_encode($json, JSON_UNESCAPED_UNICODE));
        $this->assertStringNotContainsString('es_pep', (string) json_encode($json));
        $this->assertStringNotContainsString('documento', (string) json_encode($json));
        $this->assertSame($persona->uuid, $respuesta->json('data.0.uuid'));
    }

    public function test_la_ficha_individual_responde_404_para_uuids_desconocidos(): void
    {
        $this->getJson('/api/v1/servidores/00000000-0000-0000-0000-000000000000')->assertNotFound();
    }

    public function test_los_no_publicados_no_aparecen(): void
    {
        $this->crearServidor(false);
        $this->getJson('/api/v1/servidores')->assertOk()->assertJsonPath('meta.total', 0);
    }
}
