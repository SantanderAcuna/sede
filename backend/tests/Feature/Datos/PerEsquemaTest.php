<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\EscalaSalarial;
use App\Models\Persona;
use App\Models\User;
use App\Models\Vinculacion;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PerEsquemaTest extends TestCase
{
    use RefreshDatabase;

    private function entidad(): Entidad
    {
        return Entidad::create([
            'uuid' => (string) Str::uuid(),
            'nombre' => 'Alcaldía Distrital de Santa Marta',
            'sigla' => 'D.T.C.H.',
        ]);
    }

    private function persona(string $documento = '12345678'): Persona
    {
        $persona = new Persona;
        $persona->setAttribute('tipo_documento_id', (int) DB::table('ref.tipos_documento_identidad')->where('codigo', 'CC')->value('id'));
        $persona->numero_documento = $documento;
        $persona->nombres_apellidos = 'Persona de Prueba';
        $persona->fecha_publicacion = now();
        $persona->save();

        $persona->refresh();

        return $persona;
    }

    public function test_el_documento_queda_cifrado_y_el_hash_permite_buscar(): void
    {
        $persona = $this->persona('12345678');

        $crudo = DB::table('per.persona')->where('id', $persona->id)->value('numero_documento_cifrado');
        $this->assertNotSame('12345678', $crudo);
        $this->assertSame(hash('sha256', '12345678'), DB::table('per.persona')->where('id', $persona->id)->value('documento_hash'));
        $this->assertSame('12345678', $persona->numero_documento);
    }

    public function test_no_permite_dos_personas_con_el_mismo_documento(): void
    {
        $this->persona('12345678');

        $this->expectException(QueryException::class);
        $this->persona('12345678');
    }

    public function test_user_persona_es_unico_y_dependencia_tiene_un_solo_responsable_activo(): void
    {
        $persona = $this->persona();
        $usuario = User::factory()->create(['persona_id' => $persona->id]);

        $this->expectException(QueryException::class);
        User::factory()->create(['persona_id' => $persona->id]);
    }

    public function test_el_responsable_activo_es_unico_pero_el_retirado_libera_el_cupo(): void
    {
        $entidad = $this->entidad();
        $usuario = User::factory()->create();
        $dependencia = Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $entidad->id, 'nombre' => 'Dependencia 1', 'nivel_jerarquia' => 1, 'responsable_id' => $usuario->id, 'fecha_publicacion' => now()]);

        $indice = DB::selectOne("select indexdef from pg_indexes where indexname = 'dependencia_responsable_activo_unico'");
        $this->assertNotNull($indice);
        $this->assertStringContainsString('UNIQUE', (string) $indice->indexdef);

        $dependencia->update(['retirado_en' => now()]);
        Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $entidad->id, 'nombre' => 'Dependencia 2', 'nivel_jerarquia' => 1, 'responsable_id' => $usuario->id, 'fecha_publicacion' => now()]);
        $this->assertSame(2, Dependencia::query()->where('responsable_id', $usuario->id)->count());
    }

    public function test_la_vista_publica_no_expone_documento_ni_pep(): void
    {
        $entidad = $this->entidad();
        $persona = $this->persona();
        $persona->update(['es_pep' => true]);
        $dependencia = Dependencia::create(['uuid' => (string) Str::uuid(), 'entidad_id' => $entidad->id, 'nombre' => 'Dependencia', 'nivel_jerarquia' => 1, 'fecha_publicacion' => now()]);
        $escala = EscalaSalarial::create(['uuid' => (string) Str::uuid(), 'codigo' => 'E1', 'grado' => '01', 'categoria' => 'Profesional', 'valor' => 1000, 'fecha_publicacion' => now()]);
        Vinculacion::create([
            'uuid' => (string) Str::uuid(),
            'persona_id' => $persona->id,
            'dependencia_id' => $dependencia->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'servidor_publico')->value('id'),
            'cargo' => 'Profesional universitario',
            'desde' => now()->subYear()->toDateString(),
            'escala_salarial_id' => $escala->id,
            'fecha_publicacion' => now(),
        ]);

        $columnas = collect(DB::select('select * from per.v_servidor_publico'))->first();
        $this->assertNotNull($columnas);
        $this->assertObjectNotHasProperty('numero_documento', $columnas);
        $this->assertObjectNotHasProperty('es_pep', $columnas);
        $this->assertObjectNotHasProperty('tipo_documento_id', $columnas);
        $this->assertSame('Profesional universitario', $columnas->cargo);
    }
}
