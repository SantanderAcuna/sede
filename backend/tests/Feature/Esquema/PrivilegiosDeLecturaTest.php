<?php

declare(strict_types=1);

namespace Tests\Feature\Esquema;

use App\Support\RolesBaseDeDatos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * El rol de lectura solo ve las vistas públicas de los esquemas que guardan borradores o datos personales.
 *
 * `aplicar()` concede SELECT sobre todas las tablas de todos los esquemas en cada despliegue. Los esquemas
 * `per` (datos personales), `doc` (documentos, con borradores y retirados) y `cms` (contenido en edición,
 * ADR-005) deben quedar cerrados tras esa concesión, así que se comprueba **después de `aplicar()`**, que
 * es el estado que deja cada despliegue y no el que dejó la migración.
 */
final class PrivilegiosDeLecturaTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, list<string>> Esquema → vistas que `sede_lectura` sí puede leer. */
    private const VISTAS_PUBLICAS = [
        'per' => ['v_servidor_publico', 'v_hoja_vida_publica'],
        'doc' => ['v_documento_publico'],
        'cms' => [
            'v_pagina_publicada', 'v_mapa_sitio', 'v_menu_publicado', 'v_pie_publicado', 'v_entidad_publicada',
            'v_bloques_publicados', 'v_contenido_publicado', 'v_noticias_publicadas', 'v_medio_publico', 'v_medio_variante_publica',
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Los roles de base de datos sólo existen en PostgreSQL.');
        }

        RolesBaseDeDatos::aplicar();
    }

    private function puedeLeer(string $objeto): bool
    {
        return (bool) DB::selectOne('SELECT has_table_privilege(?, ?, ?) AS si', ['sede_lectura', $objeto, 'SELECT'])->si;
    }

    /** @return list<string> Tablas base (no vistas) del esquema. */
    private function tablasDe(string $esquema): array
    {
        /** @var list<string> $tablas */
        $tablas = DB::table('pg_tables')->where('schemaname', $esquema)->pluck('tablename')->all();

        return $tablas;
    }

    public function test_el_rol_de_lectura_no_lee_ninguna_tabla_base_de_los_esquemas_cerrados(): void
    {
        foreach (array_keys(self::VISTAS_PUBLICAS) as $esquema) {
            $tablas = $this->tablasDe($esquema);
            $this->assertNotSame([], $tablas, "El esquema {$esquema} debería tener tablas");

            foreach ($tablas as $tabla) {
                $this->assertFalse($this->puedeLeer("{$esquema}.{$tabla}"), "sede_lectura no debe leer {$esquema}.{$tabla}");
            }
        }
    }

    public function test_el_rol_de_lectura_si_lee_las_vistas_publicas(): void
    {
        foreach (self::VISTAS_PUBLICAS as $esquema => $vistas) {
            foreach ($vistas as $vista) {
                $this->assertTrue($this->puedeLeer("{$esquema}.{$vista}"), "sede_lectura debe leer {$esquema}.{$vista}");
            }
        }
    }

    public function test_la_vista_de_sitios_publicados_no_se_concede_al_rol_de_lectura(): void
    {
        // El paquete (ADR-005, revisión 2026-12-01) la deja fuera: es de uso interno del panel.
        $this->assertFalse($this->puedeLeer('cms.v_sitios_publicados'));
    }
}
