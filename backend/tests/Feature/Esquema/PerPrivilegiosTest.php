<?php

declare(strict_types=1);

namespace Tests\Feature\Esquema;

use App\Support\RolesBaseDeDatos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F3 · El rol público de lectura no puede leer los datos personales del esquema `per` (spec E2).
 *
 * `per.persona` guarda el documento cifrado, su hash y la condición PEP. `sede_lectura` (copias y
 * reportes) solo debe ver las dos vistas de lista blanca. Se comprueba **después de `aplicar()`**,
 * que es el estado que deja cada despliegue: su bucle concede SELECT sobre todos los esquemas y
 * la regla de `per` lo revierte. Si alguien quita esa regla, esta prueba falla.
 */
final class PerPrivilegiosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Los roles de base de datos sólo existen en PostgreSQL.');
        }

        RolesBaseDeDatos::aplicar();
    }

    private function tiene(string $sql): bool
    {
        return (bool) DB::selectOne("SELECT {$sql} AS si")->si;
    }

    public function test_el_rol_de_lectura_no_lee_ninguna_tabla_de_per(): void
    {
        foreach (['persona', 'vinculacion', 'formacion_academica', 'experiencia_laboral', 'escala_salarial', 'vinculacion_contrato', 'hoja_vida_publicada'] as $tabla) {
            $this->assertFalse(
                $this->tiene("has_table_privilege('sede_lectura', 'per.{$tabla}', 'SELECT')"),
                "sede_lectura no debe leer per.{$tabla}",
            );
        }
    }

    public function test_el_rol_de_lectura_no_ve_documento_ni_pep_ni_siquiera_por_columna(): void
    {
        foreach (['numero_documento_cifrado', 'documento_hash', 'es_pep', 'tipo_documento_id'] as $columna) {
            $this->assertFalse(
                $this->tiene("has_column_privilege('sede_lectura', 'per.persona', '{$columna}', 'SELECT')"),
                "sede_lectura no debe leer per.persona.{$columna}",
            );
        }
    }

    public function test_el_rol_de_lectura_si_lee_las_dos_vistas_publicas(): void
    {
        foreach (['v_servidor_publico', 'v_hoja_vida_publica'] as $vista) {
            $this->assertTrue($this->tiene("has_table_privilege('sede_lectura', 'per.{$vista}', 'SELECT')"), "sede_lectura debe leer per.{$vista}");
        }
    }

    public function test_aplicar_de_nuevo_no_reabre_per(): void
    {
        RolesBaseDeDatos::aplicar();

        $this->assertFalse($this->tiene("has_table_privilege('sede_lectura', 'per.persona', 'SELECT')"));
        $this->assertTrue($this->tiene("has_table_privilege('sede_lectura', 'per.v_servidor_publico', 'SELECT')"));
    }
}
