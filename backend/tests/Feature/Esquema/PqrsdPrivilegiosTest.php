<?php

declare(strict_types=1);

namespace Tests\Feature\Esquema;

use App\Support\RolesBaseDeDatos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Privilegios de los roles de base sobre el esquema `pqrsd` (decisión del 2026-12-01).
 *
 * Las solicitudes ciudadanas se conservan por ley y llevan datos personales, así que:
 *   · `sede_app` (la aplicación) inserta, lee y actualiza, pero no borra ni vacía tablas;
 *   · `sede_lectura` (copias y reportes) lee el estado de cada solicitud, nunca a la persona.
 *
 * La restricción vive en `RolesBaseDeDatos::aplicar()`, que corre en cada despliegue: si
 * estuviera solo en una migración, el `GRANT … ON ALL TABLES` del siguiente despliegue la
 * volvería a abrir (mismo motivo que la bitácora de solo inserción).
 */
final class PqrsdPrivilegiosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Los roles de base de datos sólo existen en PostgreSQL.');
        }

        // El estado que deja cada despliegue: primero se concede todo y luego se restringe.
        RolesBaseDeDatos::aplicar();
    }

    /** Consulta un privilegio con las funciones de PostgreSQL, como lo vería el propio rol. */
    private function tiene(string $sql): bool
    {
        return (bool) DB::selectOne("SELECT {$sql} AS si")->si;
    }

    public function test_la_aplicacion_no_puede_borrar_ni_vaciar_solicitudes(): void
    {
        foreach (['solicitud', 'anexo', 'evento', 'acuse_recibo'] as $tabla) {
            $this->assertFalse(
                $this->tiene("has_table_privilege('sede_app', 'pqrsd.{$tabla}', 'DELETE')"),
                "sede_app no debe poder borrar en pqrsd.{$tabla}",
            );
            $this->assertFalse(
                $this->tiene("has_table_privilege('sede_app', 'pqrsd.{$tabla}', 'TRUNCATE')"),
                "sede_app no debe poder vaciar pqrsd.{$tabla}",
            );
        }
    }

    public function test_la_aplicacion_sigue_pudiendo_radicar_y_actualizar(): void
    {
        // Sin esto el endpoint de radicación dejaría de funcionar: es el otro lado de la regla.
        foreach (['SELECT', 'INSERT', 'UPDATE'] as $privilegio) {
            $this->assertTrue($this->tiene("has_table_privilege('sede_app', 'pqrsd.solicitud', '{$privilegio}')"));
        }
    }

    public function test_el_rol_de_lectura_no_ve_los_datos_personales(): void
    {
        $personales = [
            'nombre_razon_social', 'numero_documento', 'correo', 'telefono', 'direccion',
            'barrio_vereda', 'municipio', 'objeto', 'ip_origen', 'codigo_seguimiento',
        ];
        foreach ($personales as $columna) {
            $this->assertFalse(
                $this->tiene("has_column_privilege('sede_lectura', 'pqrsd.solicitud', '{$columna}', 'SELECT')"),
                "sede_lectura no debe leer pqrsd.solicitud.{$columna}",
            );
        }
        $this->assertFalse($this->tiene("has_column_privilege('sede_lectura', 'pqrsd.anexo', 'nombre_original', 'SELECT')"));
        $this->assertFalse($this->tiene("has_column_privilege('sede_lectura', 'pqrsd.anexo', 'ruta', 'SELECT')"));
    }

    public function test_el_rol_de_lectura_si_ve_el_estado_de_cada_solicitud(): void
    {
        foreach (['radicado_anio', 'radicado_consecutivo', 'tipo', 'estado', 'created_at'] as $columna) {
            $this->assertTrue(
                $this->tiene("has_column_privilege('sede_lectura', 'pqrsd.solicitud', '{$columna}', 'SELECT')"),
                "sede_lectura debe poder leer pqrsd.solicitud.{$columna} para los reportes",
            );
        }
    }

    public function test_aplicar_de_nuevo_no_reabre_los_privilegios(): void
    {
        RolesBaseDeDatos::aplicar();

        $this->assertFalse($this->tiene("has_table_privilege('sede_app', 'pqrsd.solicitud', 'DELETE')"));
        $this->assertFalse($this->tiene("has_column_privilege('sede_lectura', 'pqrsd.solicitud', 'correo', 'SELECT')"));
    }
}
