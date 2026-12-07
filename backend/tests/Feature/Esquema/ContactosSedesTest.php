<?php

declare(strict_types=1);

namespace Tests\Feature\Esquema;

use App\Models\Contacto;
use App\Models\Entidad;
use App\Models\HorarioAtencion;
use App\Models\RedSocial;
use App\Models\Sede;
use App\Models\TipoContacto;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Fase 1: `ent.contacto`, `ent.sede` y `ent.horario_atencion`.
 */
final class ContactosSedesTest extends TestCase
{
    use RefreshDatabase;

    private function entidad(): Entidad
    {
        return Entidad::create(['nombre' => 'Alcaldía Distrital']);
    }

    /** @return array{0: int, 1: int} */
    private function ubicacion(): array
    {
        $departamento = DB::table('ref.departamentos')->insertGetId(['codigo' => '47', 'nombre' => 'MAGDALENA']);
        $municipio = DB::table('ref.municipios')->insertGetId([
            'codigo' => '47001', 'nombre' => 'SANTA MARTA', 'departamento_id' => $departamento,
        ]);

        return [(int) $departamento, (int) $municipio];
    }

    /** @param array<string, mixed> $datos */
    private function sede(array $datos = []): Sede
    {
        [$departamento, $municipio] = $this->ubicacion();

        return Sede::create(array_merge([
            'entidad_id' => $this->entidad()->id,
            'nombre' => 'Palacio Municipal',
            'direccion' => 'Calle 14 No. 2-49',
            'departamento_id' => $departamento,
            'municipio_id' => $municipio,
        ], $datos));
    }

    public function test_un_contacto_usa_el_catalogo_de_tipos(): void
    {
        $contacto = Contacto::create([
            'tipo_contacto_id' => TipoContacto::query()->where('codigo', 'telefono')->value('id'),
            'valor' => '(+57) 605 420 9600',
        ]);

        $tipo = $contacto->tipo;
        $this->assertNotNull($tipo);
        $this->assertSame('telefono', $tipo->codigo);
    }

    public function test_solo_hay_una_sede_principal_por_entidad(): void
    {
        $sede = $this->sede(['es_principal' => true]);

        $this->expectException(QueryException::class);

        $this->sede(['es_principal' => true, 'entidad_id' => $sede->entidad_id, 'nombre' => 'Otra']);
    }

    public function test_el_horario_valida_dia_y_horas(): void
    {
        $sede = $this->sede();

        HorarioAtencion::create([
            'sede_id' => $sede->id, 'dia_semana' => 7,
            'hora_inicio' => '08:00', 'hora_fin' => '12:00',
        ]);

        $this->expectException(QueryException::class);

        HorarioAtencion::create([
            'sede_id' => $sede->id, 'dia_semana' => 8,
            'hora_inicio' => '08:00', 'hora_fin' => '12:00',
        ]);
    }

    public function test_el_horario_exige_inicio_anterior_al_fin(): void
    {
        $sede = $this->sede();

        $this->expectException(QueryException::class);

        HorarioAtencion::create([
            'sede_id' => $sede->id, 'dia_semana' => 1,
            'hora_inicio' => '18:00', 'hora_fin' => '08:00',
        ]);
    }

    public function test_el_catalogo_de_redes_sociales_existe(): void
    {
        $this->assertSame(6, RedSocial::query()->count());
    }
}
