<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.8 · La vista de criterios trae también de dónde se descarga la evidencia.
 *
 * Un documento de transparencia es un archivo propio (`archivo_uuid`) o una dirección externa (`url_externa`); la ruta de
 * descarga solo existe para el primero, así que la API necesita saber cuál es para armar un enlace que funcione.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE VIEW acc.v_criterio_estado_publico AS
        SELECT c.codigo, c.nombre, c.es_obligatorio, c.referencia_wcag, c.fila_ita,
               e.cumple, e.nivel_conformidad, e.evaluado_en, e.url_evaluada, e.herramienta,
               e.evidencia_slug, e.evidencia_titulo, e.evidencia_archivo_uuid, e.evidencia_url_externa
          FROM acc.criterio c
          LEFT JOIN LATERAL (
                SELECT ev.cumple, ev.nivel_conformidad, ev.evaluado_en, ev.url_evaluada, ev.herramienta,
                       d.slug AS evidencia_slug, d.titulo AS evidencia_titulo,
                       d.archivo_uuid AS evidencia_archivo_uuid, d.url_externa AS evidencia_url_externa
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
};
