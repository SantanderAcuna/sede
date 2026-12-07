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
use DateTimeZone;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Un responsable es vigente sin fecha de fin, o hasta su fecha `hasta` inclusive.
 *
 * Lo que se protege: que quien pasó su fecha de fin deje de ser el responsable (en el servicio, en el
 * panel y con la tarea diaria), que el día de la fecha de fin todavía cuente, que sin fecha de fin sea
 * indefinido y que soltar al responsable no borre al servidor ni a quien sigue vigente.
 */
final class ResponsableVigenciaTest extends TestCase
{
    use RefreshDatabase;

    private Dependencia $dependencia;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-10 10:00:00');
        $entidad = Entidad::create(['uuid' => (string) Str::uuid(), 'nombre' => 'Alcaldía']);
        $this->dependencia = Dependencia::create([
            'uuid' => (string) Str::uuid(), 'entidad_id' => $entidad->id, 'nombre' => 'Secretaría de Prueba', 'nivel_jerarquia' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /**
     * @param  bool  $marcado  Si queda marcado como responsable; solo uno vigente puede estarlo por dependencia.
     */
    private function responsable(?string $hasta, string $nombre = 'Persona de Prueba', bool $marcado = true): Vinculacion
    {
        $persona = new Persona;
        $persona->nombres_apellidos = $nombre;
        $persona->fecha_publicacion = now();
        $persona->save();

        $vinculo = Vinculacion::create([
            'uuid' => (string) Str::uuid(),
            'persona_id' => $persona->id,
            'dependencia_id' => $this->dependencia->id,
            'tipo_vinculacion_id' => DB::table('ref.tipos_vinculacion')->where('codigo', 'servidor_publico')->value('id'),
            'cargo' => 'Secretario',
            'desde' => '2025-01-01',
            'hasta' => $hasta,
            'es_responsable' => $marcado,
            'fecha_publicacion' => now(),
        ]);
        $this->dependencia->update(['responsable_nombre' => $nombre, 'responsable_cargo' => 'Secretario']);

        return $vinculo;
    }

    public function test_sin_fecha_de_fin_es_vigente_y_con_fecha_lo_es_hasta_ese_dia_inclusive(): void
    {
        $servicio = app(ResponsableDeDependencia::class);

        $this->responsable(null);
        $this->assertNotNull($servicio->vigente($this->dependencia), 'Sin hasta, la vinculación no tiene fin.');

        Vinculacion::query()->update(['hasta' => '2026-12-10']);
        $this->assertNotNull($servicio->vigente($this->dependencia), 'El día de la fecha de fin todavía cuenta.');

        Vinculacion::query()->update(['hasta' => '2026-12-09']);
        $this->assertNull($servicio->vigente($this->dependencia), 'Pasada la fecha de fin ya no dirige.');
    }

    public function test_esta_vigente_sigue_la_misma_regla_y_un_retirado_nunca_es_vigente(): void
    {
        $this->assertTrue($this->responsable(null, 'Sin Fin', false)->estaVigente());
        $this->assertTrue($this->responsable('2026-12-10', 'Termina Hoy', false)->estaVigente());
        $this->assertFalse($this->responsable('2026-12-09', 'Terminó Ayer', false)->estaVigente());

        $retirado = $this->responsable(null, 'Retirado', false);
        $retirado->update(['retirado_en' => now()]);
        $this->assertFalse($retirado->estaVigente());
    }

    public function test_liberar_vencidos_deja_la_dependencia_sin_responsable_y_conserva_al_servidor(): void
    {
        $vencido = $this->responsable('2026-12-09', 'Quien Terminó');

        $liberados = app(ResponsableDeDependencia::class)->liberarVencidos();

        $this->assertSame(1, $liberados);
        $this->assertFalse($vencido->refresh()->es_responsable);
        $this->assertNull($this->dependencia->refresh()->responsable_nombre);
        $this->assertNull($this->dependencia->responsable_cargo);
        $this->assertTrue(Persona::query()->whereKey($vencido->persona_id)->exists(), 'Sigue en el directorio como servidor.');
        $this->assertNull($vencido->retirado_en, 'No se retira: solo deja de ser responsable.');
    }

    public function test_liberar_vencidos_no_toca_al_que_sigue_vigente_ni_al_del_dia_de_fin(): void
    {
        $this->responsable('2026-12-10', 'Termina Hoy');

        $this->assertSame(0, app(ResponsableDeDependencia::class)->liberarVencidos());
        $this->assertSame('Termina Hoy', $this->dependencia->refresh()->responsable_nombre);
    }

    public function test_correrlo_dos_veces_deja_lo_mismo(): void
    {
        $this->responsable('2026-12-09');

        $this->assertSame(1, app(ResponsableDeDependencia::class)->liberarVencidos());
        $this->assertSame(0, app(ResponsableDeDependencia::class)->liberarVencidos());
    }

    public function test_el_comando_informa_cuantos_soltó(): void
    {
        $this->responsable('2026-12-09');

        $this->assertSame(0, Artisan::call('responsables:liberar-vencidos'));
        $this->assertStringContainsString('Responsables liberados: 1.', Artisan::output());
    }

    public function test_la_agenda_lo_corre_a_diario_de_madrugada_hora_de_bogota(): void
    {
        Artisan::call('schedule:list');
        /** @var Event|null $tarea */
        $tarea = collect(app(Schedule::class)->events())
            ->first(static fn (Event $evento): bool => str_ends_with((string) $evento->command, 'responsables:liberar-vencidos'));

        $this->assertNotNull($tarea, 'Falta responsables:liberar-vencidos en la agenda.');
        $this->assertSame('10 0 * * *', $tarea->expression);
        $zona = $tarea->timezone;
        $this->assertSame('America/Bogota', $zona instanceof DateTimeZone ? $zona->getName() : $zona);
    }

    public function test_el_panel_no_deja_como_responsable_a_un_vinculo_que_ya_termino(): void
    {
        $this->seed(PermissionSeeder::class);
        $gestor = User::factory()->create();
        $gestor->givePermissionTo(['servidores.ver', 'servidores.editar']);
        $vinculo = $this->responsable(null, 'Quien Dirigía');

        $this->actingAs($gestor)->patchJson('/api/v1/panel/servidores/'.$vinculo->persona->uuid, [
            'nombres_apellidos' => 'Quien Dirigía',
            'dependencia_id' => $this->dependencia->id,
            'tipo_vinculacion_id' => $vinculo->tipo_vinculacion_id,
            'cargo' => 'Secretario',
            'desde' => '2025-01-01',
            'hasta' => '2026-12-09',
            'es_responsable' => true,
        ])->assertOk();

        $this->assertFalse($vinculo->refresh()->es_responsable);
        $this->assertNull($this->dependencia->refresh()->responsable_nombre);
    }
}
