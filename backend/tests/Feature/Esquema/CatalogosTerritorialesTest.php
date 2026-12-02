<?php

declare(strict_types=1);

namespace Tests\Feature\Esquema;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Fase 1: catálogos DANE (departamentos y municipios) con códigos como texto.
 */
final class CatalogosTerritorialesTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_municipio_pertenece_a_un_departamento(): void
    {
        $departamento = DB::table('ref.departamentos')->insertGetId([
            'codigo' => '47', 'nombre' => 'MAGDALENA',
        ]);

        DB::table('ref.municipios')->insert([
            'codigo' => '47001', 'nombre' => 'SANTA MARTA', 'departamento_id' => $departamento,
        ]);

        $this->assertSame(
            'MAGDALENA',
            DB::table('ref.municipios')
                ->join('ref.departamentos', 'ref.departamentos.id', '=', 'ref.municipios.departamento_id')
                ->where('ref.municipios.codigo', '47001')
                ->value('ref.departamentos.nombre'),
        );
    }

    public function test_el_codigo_de_municipio_es_unico(): void
    {
        $departamento = DB::table('ref.departamentos')->insertGetId([
            'codigo' => '47', 'nombre' => 'MAGDALENA',
        ]);

        DB::table('ref.municipios')->insert([
            'codigo' => '47001', 'nombre' => 'SANTA MARTA', 'departamento_id' => $departamento,
        ]);

        $this->expectException(QueryException::class);

        DB::table('ref.municipios')->insert([
            'codigo' => '47001', 'nombre' => 'DUPLICADO', 'departamento_id' => $departamento,
        ]);
    }

    public function test_no_se_acepta_un_departamento_inexistente(): void
    {
        $this->expectException(QueryException::class);

        DB::table('ref.municipios')->insert([
            'codigo' => '99999', 'nombre' => 'FANTASMA', 'departamento_id' => 999999,
        ]);
    }
}
