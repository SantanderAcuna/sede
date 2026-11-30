<?php

declare(strict_types=1);

namespace Tests\Feature\Consola;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Fase 1: importación del catálogo DANE (33 departamentos, 1.122 municipios).
 */
final class DivipolaImportarTest extends TestCase
{
    use RefreshDatabase;

    private function archivo(): string
    {
        return database_path('data/divipola_2026.csv');
    }

    public function test_importa_las_cifras_verificadas_de_divipola(): void
    {
        $this->artisan('divipola:importar', ['archivo' => $this->archivo()])
            ->assertExitCode(0);

        $this->assertSame(33, DB::table('ref.departamentos')->count());
        $this->assertSame(1122, DB::table('ref.municipios')->count());
    }

    public function test_santa_marta_queda_en_magdalena(): void
    {
        $this->artisan('divipola:importar', ['archivo' => $this->archivo()])->assertExitCode(0);

        $departamento = DB::table('ref.municipios')
            ->join('ref.departamentos', 'ref.departamentos.id', '=', 'ref.municipios.departamento_id')
            ->where('ref.municipios.codigo', '47001')
            ->first(['ref.municipios.nombre as municipio', 'ref.departamentos.codigo as departamento', 'ref.departamentos.nombre as nombre_departamento']);

        $this->assertNotNull($departamento);
        $this->assertSame('SANTA MARTA', $departamento->municipio);
        $this->assertSame('47', $departamento->departamento);
        $this->assertSame('MAGDALENA', $departamento->nombre_departamento);
    }

    public function test_es_idempotente(): void
    {
        $this->artisan('divipola:importar', ['archivo' => $this->archivo()])->assertExitCode(0);
        $this->artisan('divipola:importar', ['archivo' => $this->archivo()])->assertExitCode(0);

        $this->assertSame(33, DB::table('ref.departamentos')->count());
        $this->assertSame(1122, DB::table('ref.municipios')->count());
    }

    public function test_dry_run_no_escribe(): void
    {
        $this->artisan('divipola:importar', ['archivo' => $this->archivo(), '--dry-run' => true])
            ->assertExitCode(0);

        $this->assertSame(0, DB::table('ref.departamentos')->count());
        $this->assertSame(0, DB::table('ref.municipios')->count());
    }
}
