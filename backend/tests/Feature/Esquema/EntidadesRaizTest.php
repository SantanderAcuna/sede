<?php

declare(strict_types=1);

namespace Tests\Feature\Esquema;

use App\Models\Entidad;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 1: jerarquía de entidades y raíz única.
 *
 * - Una sola entidad con `entidad_padre_id` nulo (índice único parcial).
 * - Las hijas referencian a su padre y el padre no se borra con hijas (RESTRICT).
 */
final class EntidadesRaizTest extends TestCase
{
    use RefreshDatabase;

    /** @param array<string, mixed> $datos */
    private function crear(array $datos = []): Entidad
    {
        return Entidad::create(array_merge([
            'nombre' => 'Alcaldía de prueba',
        ], $datos));
    }

    public function test_solo_puede_existir_una_entidad_raiz(): void
    {
        $this->crear(['nombre' => 'Alcaldía Distrital']);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/entidad_raiz_unica/');

        $this->crear(['nombre' => 'Segunda raíz']);
    }

    public function test_una_entidad_hija_pertenece_a_un_padre(): void
    {
        $raiz = $this->crear(['nombre' => 'Alcaldía Distrital']);
        $hija = $this->crear(['nombre' => 'INRED', 'entidad_padre_id' => $raiz->id]);

        $padre = $hija->padre;
        $this->assertNotNull($padre);
        $this->assertTrue($padre->is($raiz));
        $this->assertTrue($raiz->hijas->contains($hija));
    }

    public function test_no_se_borra_un_padre_con_hijas(): void
    {
        $raiz = $this->crear(['nombre' => 'Alcaldía Distrital']);
        $this->crear(['nombre' => 'INRED', 'entidad_padre_id' => $raiz->id]);

        $this->expectException(QueryException::class);

        $raiz->delete();
    }
}
