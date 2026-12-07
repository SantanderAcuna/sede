<?php

declare(strict_types=1);

namespace Tests\Feature\Consola;

use App\Models\Entidad;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * T12: consolidación de datos de la Fase 1 (redes, pendientes y entidad obligatoria).
 */
final class ConsolidarFase1Test extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $argumentos */
    private function ejecutar(array $argumentos = []): void
    {
        $resultado = $this->artisan('sede:f1-consolidar', $argumentos);
        if (is_int($resultado)) {
            $this->assertSame(0, $resultado);

            return;
        }
        $resultado->assertExitCode(0);
    }

    public function test_el_ensayo_no_escribe_nada(): void
    {
        $this->ejecutar();

        $this->assertSame(0, DB::table('ent.red_social')->count());
        $this->assertSame(0, DB::table('ent.dato_por_confirmar')->count());
    }

    public function test_consolida_redes_pendientes_y_entidad_obligatoria(): void
    {
        Entidad::create([
            'nombre' => 'Alcaldía Distrital de Santa Marta',
            'redes' => [['red' => 'facebook', 'url' => 'https://facebook.com/x']],
            'datos_por_confirmar' => ['mision', 'vision'],
        ]);

        $this->ejecutar(['--aplicar' => true]);

        $this->assertSame(1, DB::table('ent.red_social')->count());
        $this->assertSame(2, DB::table('ent.dato_por_confirmar')->count());
        $this->assertSame(0, (int) DB::table('ent.dependencia')->whereNull('entidad_id')->count());

        $this->assertDatabaseHas('ent.red_social', ['url' => 'https://facebook.com/x']);
        $this->assertDatabaseHas('ent.dato_por_confirmar', ['campo' => 'mision']);

        $this->expectException(QueryException::class);
        DB::table('ent.dependencia')->insert([
            'nombre' => 'Sin entidad', 'orden' => 999, 'nivel_jerarquia' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
