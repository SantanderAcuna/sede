<?php

declare(strict_types=1);

namespace Tests\Feature\Datos;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class CatalogosTerritorialesTest extends TestCase
{
    use RefreshDatabase;

    public function test_departamentos_y_municipios_tienen_datos_para_los_selectores(): void
    {
        $this->assertSame(33, DB::table('ref.departamentos')->count());
        $this->assertSame(12, DB::table('ref.municipios')->count());
        $magdalena = DB::table('ref.departamentos')->where('codigo', '47')->value('id');
        $this->assertSame('Santa Marta', DB::table('ref.municipios')->where('departamento_id', $magdalena)->value('nombre'));
    }
}
