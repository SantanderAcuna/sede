<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.8 · La vista pública de criterios muestra la evidencia de la evaluación.
 *
 * Solo sale un documento publicado y no retirado: lo demás (borradores, retirados) no llega al sitio. Los otros campos de la
 * evaluación siguen sin publicarse (persona evaluadora, hallazgo). La vista conserva sus columnas y agrega dos al final.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE VIEW acc.v_criterio_estado_publico AS
        SELECT c.codigo, c.nombre, c.es_obligatorio, c.referencia_wcag, c.fila_ita,
               e.cumple, e.nivel_conformidad, e.evaluado_en, e.url_evaluada, e.herramienta,
               e.evidencia_slug, e.evidencia_titulo
          FROM acc.criterio c
          LEFT JOIN LATERAL (
                SELECT ev.cumple, ev.nivel_conformidad, ev.evaluado_en, ev.url_evaluada, ev.herramienta,
                       d.slug AS evidencia_slug, d.titulo AS evidencia_titulo
                  FROM acc.evaluacion ev
                  LEFT JOIN doc.documento d ON d.id = ev.evidencia_documento_id AND d.fecha_publicacion IS NOT NULL AND d.retirado_en IS NULL
                 WHERE ev.criterio_id = c.id AND ev.retirado_en IS NULL
                 ORDER BY ev.evaluado_en DESC, ev.id DESC
                 LIMIT 1) e ON true;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP VIEW acc.v_criterio_estado_publico;
        CREATE VIEW acc.v_criterio_estado_publico AS
        SELECT c.codigo, c.nombre, c.es_obligatorio, c.referencia_wcag, c.fila_ita,
               e.cumple, e.nivel_conformidad, e.evaluado_en, e.url_evaluada, e.herramienta
          FROM acc.criterio c
          LEFT JOIN LATERAL (
                SELECT ev.cumple, ev.nivel_conformidad, ev.evaluado_en, ev.url_evaluada, ev.herramienta
                  FROM acc.evaluacion ev
                 WHERE ev.criterio_id = c.id AND ev.retirado_en IS NULL
                 ORDER BY ev.evaluado_en DESC, ev.id DESC
                 LIMIT 1) e ON true;
        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_lectura') THEN
                GRANT SELECT ON acc.v_criterio_estado_publico TO sede_lectura;
            END IF;
        END $$;
        SQL);
    }
};
