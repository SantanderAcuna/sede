<?php

declare(strict_types=1);

namespace Tests\Feature\Esquema;

use App\Models\Dependencia;
use App\Models\Entidad;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fase 1: jerarquía de `ent.dependencia`.
 *
 * - El padre debe existir y pertenecer a la misma entidad.
 * - No hay autorreferencia ni ciclos.
 * - La profundidad máxima es de 5 niveles (5 nodos, 4 enlaces).
 */
final class DependenciasJerarquiaTest extends TestCase
{
    use RefreshDatabase;

    private function raiz(): Entidad
    {
        return Entidad::create(['nombre' => 'Alcaldía Distrital']);
    }

    /** @param array<string, mixed> $datos */
    private function dependencia(array $datos = []): Dependencia
    {
        return Dependencia::create(array_merge([
            'nombre' => 'Dependencia '.uniqid(),
            'orden' => 0,
        ], $datos));
    }

    public function test_el_padre_debe_pertenecer_a_la_misma_entidad(): void
    {
        $raiz = $this->raiz();
        $hija = Entidad::create(['nombre' => 'INRED', 'entidad_padre_id' => $raiz->id]);

        $padre = $this->dependencia(['entidad_id' => $raiz->id]);
        $otra = $this->dependencia(['entidad_id' => $hija->id]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/misma entidad/');

        $otra->update(['dependencia_padre_id' => $padre->id]);
    }

    public function test_una_dependencia_no_puede_ser_su_propio_padre(): void
    {
        $dependencia = $this->dependencia(['entidad_id' => $this->raiz()->id]);

        $this->expectException(QueryException::class);

        $dependencia->update(['dependencia_padre_id' => $dependencia->id]);
    }

    public function test_no_se_permite_un_ciclo(): void
    {
        $padre = $this->dependencia(['entidad_id' => $this->raiz()->id]);
        $hija = $this->dependencia(['entidad_id' => $padre->entidad_id, 'dependencia_padre_id' => $padre->id]);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/Ciclo/');

        $padre->update(['dependencia_padre_id' => $hija->id]);
    }

    public function test_la_profundidad_maxima_es_de_cinco_niveles(): void
    {
        $entidad = $this->raiz()->id;

        $nivel1 = $this->dependencia(['entidad_id' => $entidad]);
        $nivel2 = $this->dependencia(['entidad_id' => $entidad, 'dependencia_padre_id' => $nivel1->id]);
        $nivel3 = $this->dependencia(['entidad_id' => $entidad, 'dependencia_padre_id' => $nivel2->id]);
        $nivel4 = $this->dependencia(['entidad_id' => $entidad, 'dependencia_padre_id' => $nivel3->id]);
        $nivel5 = $this->dependencia(['entidad_id' => $entidad, 'dependencia_padre_id' => $nivel4->id]);

        $padre = $nivel5->padre;
        $this->assertNotNull($padre);
        $this->assertSame($nivel4->id, $padre->id);

        $this->expectException(QueryException::class);
        $this->expectExceptionMessageMatches('/5 niveles/');

        $this->dependencia(['entidad_id' => $entidad, 'dependencia_padre_id' => $nivel5->id]);
    }
}
