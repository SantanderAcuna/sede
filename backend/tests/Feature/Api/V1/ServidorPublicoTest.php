<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\EscalaSalarial;
use App\Models\ExperienciaLaboral;
use App\Models\FormacionAcademica;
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
        $persona->pais_nacimiento_id = DB::table('ref.paises')->where('codigo', 'CO')->value('id');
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

        FormacionAcademica::create([
            'uuid' => (string) Str::uuid(),
            'persona_id' => $persona->id,
            'nivel_educativo_id' => DB::table('ref.niveles_educativos')->where('codigo', 'profesional')->value('id'),
            'titulo' => 'Ingeniería de Sistemas',
            'institucion' => 'Universidad de Prueba',
            'anio' => 2015,
            'fecha_publicacion' => $publicado ? now() : null,
        ]);
        ExperienciaLaboral::create([
            'uuid' => (string) Str::uuid(),
            'persona_id' => $persona->id,
            'entidad' => 'Alcaldía de Prueba',
            'cargo' => 'Analista',
            'desde' => now()->subYears(3)->toDateString(),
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

    public function test_los_alias_publicos_del_diseno_responden(): void
    {
        $this->crearServidor();
        $this->getJson('/api/v1/site/servidores')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/site/hojas-vida')->assertOk();
        $this->getJson('/api/v1/site/servidores?tipo=Servidor%20p%C3%BAblico')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_la_ficha_individual_publica_formacion_y_experiencia(): void
    {
        [$persona] = $this->crearServidor();
        $respuesta = $this->getJson("/api/v1/servidores/{$persona->uuid}")->assertOk()
            ->assertJsonPath('data.lugar_nacimiento.pais', 'Colombia')
            ->assertJsonPath('data.formaciones.0.nivel', 'Profesional')
            ->assertJsonPath('data.formaciones.0.titulo', 'Ingeniería de Sistemas')
            ->assertJsonPath('data.experiencias.0.entidad', 'Alcaldía de Prueba');
        $this->assertStringNotContainsString('12345678', (string) json_encode($respuesta->json()));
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

    /** Spec E4: 30 servidores publicados, `page=2&per_page=10` devuelve 10 y el total correcto; un retirado no cuenta. */
    public function test_la_segunda_pagina_trae_diez_y_el_total_correcto_sin_los_retirados(): void
    {
        $entidad = Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía Distrital de Santa Marta']);
        $dependencia = Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $entidad->id, 'nombre' => 'Dependencia de Prueba', 'nivel_jerarquia' => 1, 'fecha_publicacion' => now()]);
        $tipoDocumento = (int) DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id');
        $tipoVinculacion = (int) DB::table('ref.tipos_vinculacion')->where('codigo', 'servidor_publico')->value('id');

        $retirado = null;
        for ($i = 1; $i <= 31; $i++) {
            $persona = new Persona;
            $persona->setAttribute('tipo_documento_id', $tipoDocumento);
            $persona->numero_documento = (string) (10000000 + $i);
            $persona->nombres_apellidos = sprintf('Servidor %02d', $i);
            $persona->fecha_publicacion = now();
            $persona->save();
            Vinculacion::create([
                'uuid' => (string) Str::uuid(),
                'persona_id' => $persona->id,
                'dependencia_id' => $dependencia->id,
                'tipo_vinculacion_id' => $tipoVinculacion,
                'cargo' => 'Profesional',
                'desde' => now()->subYear()->toDateString(),
                'fecha_publicacion' => now(),
            ]);
            $retirado = $i === 31 ? $persona : $retirado;
        }
        DB::table('per.persona')->where('id', $retirado?->id)->update(['retirado_en' => now()]);

        $pagina2 = $this->getJson('/api/v1/servidores?per_page=10&page=2')->assertOk();
        $pagina2->assertJsonPath('meta.total', 30)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 3);
        $this->assertCount(10, $pagina2->json('data'));

        $this->assertCount(10, $this->getJson('/api/v1/servidores?per_page=10&page=3')->assertOk()->json('data'));
        $this->assertCount(0, $this->getJson('/api/v1/servidores?per_page=10&page=4')->assertOk()->json('data'));
        $this->assertStringNotContainsString('Servidor 31', (string) json_encode($this->getJson('/api/v1/servidores?per_page=50')->json()));
    }

    public function test_filtra_por_el_uuid_de_la_dependencia_aunque_el_nombre_se_repita(): void
    {
        $entidad = Entidad::query()->first() ?? Entidad::create(['nombre' => 'Alcaldía']);
        $crear = fn (): Dependencia => Dependencia::create(['entidad_id' => $entidad->id, 'nombre' => 'Oficina de Apoyo', 'nivel_jerarquia' => 1]);
        $padre = Dependencia::create(['entidad_id' => $entidad->id, 'nombre' => 'Secretaría de Salud', 'nivel_jerarquia' => 1]);
        $vacia = $crear();
        $otra = Dependencia::create(['entidad_id' => $entidad->id, 'nombre' => 'Oficina de Apoyo', 'dependencia_padre_id' => $padre->id, 'nivel_jerarquia' => 2]);

        $this->getJson('/api/v1/servidores?dependencia_uuid='.$vacia->refresh()->uuid)->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/servidores?dependencia_uuid='.$otra->refresh()->uuid)->assertOk();
        $this->getJson('/api/v1/servidores?dependencia_uuid=no-es-uuid')->assertUnprocessable();
    }
}
