<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Entidad;
use App\Models\HorarioAtencion;
use App\Models\Sede;
use App\Models\TipoContacto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Fase 1: catálogos públicos (dependencias, sedes, contactos) y su inclusión en /entidad.
 */
final class CatalogoPublicoTest extends TestCase
{
    use RefreshDatabase;

    private Entidad $entidad;

    private Sede $sede;

    protected function setUp(): void
    {
        parent::setUp();

        $this->entidad = Entidad::create([
            'nombre' => 'Alcaldía Distrital',
            'mision' => 'Misión pública',
            'vision' => 'Visión pública',
        ]);

        $departamento = DB::table('ref.departamentos')->insertGetId(['codigo' => '47', 'nombre' => 'MAGDALENA']);
        $municipio = DB::table('ref.municipios')->insertGetId([
            'codigo' => '47001', 'nombre' => 'SANTA MARTA', 'departamento_id' => $departamento,
        ]);

        $this->sede = Sede::create([
            'entidad_id' => $this->entidad->id,
            'nombre' => 'Sede principal',
            'direccion' => 'Calle 14 No. 2-49',
            'departamento_id' => $departamento,
            'municipio_id' => $municipio,
            'es_principal' => true,
        ]);

        HorarioAtencion::create([
            'sede_id' => $this->sede->id, 'dia_semana' => 1,
            'hora_inicio' => '08:00', 'hora_fin' => '12:00',
        ]);

        $tipo = TipoContacto::query()->where('codigo', 'telefono')->firstOrFail();
        Contacto::create([
            'tipo_contacto_id' => $tipo->id,
            'valor' => '(+57) 605 420 9600',
            'canal' => 'conmutador',
        ]);

        Dependencia::create(['entidad_id' => $this->entidad->id, 'nombre' => 'Dependencia de Prueba A', 'orden' => 200, 'nivel_jerarquia' => 1]);
        Dependencia::create(['entidad_id' => $this->entidad->id, 'nombre' => 'Dependencia de Prueba B', 'orden' => 199, 'nivel_jerarquia' => 1]);
    }

    public function test_lista_las_dependencias_en_orden(): void
    {
        $respuesta = $this->getJson('/api/v1/dependencias');

        $respuesta->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.total', 15)
            ->assertJsonPath('data.13.nombre', 'Dependencia de Prueba B')
            ->assertJsonPath('data.14.nombre', 'Dependencia de Prueba A')
            ->assertJsonStructure(['data' => [['id', 'uuid', 'nombre', 'codigo', 'nivel_jerarquia', 'padre_id', 'correo', 'extension']]]);
    }

    public function test_los_catalogos_se_paginan_con_per_page(): void
    {
        $respuesta = $this->getJson('/api/v1/dependencias?per_page=1');

        $respuesta->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 15);
    }

    public function test_un_per_page_mayor_a_100_se_rechaza(): void
    {
        $this->getJson('/api/v1/dependencias?per_page=101')
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_lista_las_sedes_con_ubicacion_y_horarios(): void
    {
        $respuesta = $this->getJson('/api/v1/sedes');

        $respuesta->assertOk()
            ->assertJsonPath('data.0.nombre', 'Sede principal')
            ->assertJsonPath('data.0.departamento', 'MAGDALENA')
            ->assertJsonPath('data.0.municipio', 'SANTA MARTA')
            ->assertJsonPath('data.0.horarios.0.dia_semana', 1)
            ->assertJsonPath('data.0.horarios.0.hora_inicio', '08:00');
    }

    public function test_lista_los_contactos_con_su_tipo(): void
    {
        $respuesta = $this->getJson('/api/v1/contactos');

        $respuesta->assertOk()
            ->assertJsonPath('data.0.tipo.codigo', 'telefono')
            ->assertJsonPath('data.0.valor', '(+57) 605 420 9600');
    }

    public function test_la_entidad_incluye_mision_vision_y_catalogos(): void
    {
        $respuesta = $this->getJson('/api/v1/entidad');

        $respuesta->assertOk()
            ->assertJsonPath('data.mision', 'Misión pública')
            ->assertJsonPath('data.vision', 'Visión pública')
            ->assertJsonCount(1, 'data.contactos')
            ->assertJsonCount(1, 'data.sedes')
            ->assertJsonCount(2, 'data.dependencias');
    }
}
