<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.4b: dos vistas públicas entregan el uuid de la imagen en lugar de obligar a emparejar por ruta.
 *
 * - `v_medio_publico.archivo_uuid` es el uuid del archivo en `public.file_media`; el controlador deja de buscarlo
 *   por `path`, que no es único.
 * - `v_noticias_publicadas.imagen_medio_uuid` es el uuid de la ficha del medio de la imagen principal; con él las
 *   listas de noticias del CMS arman la URL pública de la imagen sin exponer ids internos.
 *
 * Las columnas nuevas van al final, así `CREATE OR REPLACE VIEW` conserva los privilegios del rol de lectura.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE VIEW cms.v_medio_publico WITH (security_barrier = true) AS
        SELECT m.id, m.uuid, m.sitio_id, tm.codigo AS tipo_codigo, m.nombre, fm.mime_type AS mime, fm.size AS bytes,
               m.ancho_px, m.alto_px, m.alt_defecto, m.credito, m.licencia,
               ci.codigo AS idioma_codigo, fm.hash_sha256,
               fm.path AS clave_almacenamiento, fm.uuid AS archivo_uuid
          FROM cms.medio m
          JOIN public.file_media fm ON fm.uuid = m.file_media_uuid
          JOIN cms.tipo_medio tm ON tm.id = m.tipo_medio_id
          LEFT JOIN cms.idioma ci ON ci.id = m.idioma_id
         WHERE m.es_publico;

        CREATE OR REPLACE VIEW cms.v_noticias_publicadas AS
        SELECT n.pagina_id, vp.slug, vp.titulo, vp.resumen, vp.publicada_en,
               n.fecha_noticia, n.destacada, cn.codigo AS categoria, fm.path AS imagen_ruta,
               m.alt_defecto AS imagen_alt, m.uuid AS imagen_medio_uuid
          FROM cms.noticia n
          JOIN cms.v_pagina_publicada vp ON vp.pagina_id = n.pagina_id
          LEFT JOIN cms.categoria_noticia cn ON cn.id = n.categoria_noticia_id
          LEFT JOIN cms.medio m ON m.id = n.imagen_principal_id AND m.es_publico
          LEFT JOIN public.file_media fm ON fm.uuid = m.file_media_uuid
         ORDER BY n.fecha_noticia DESC;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP VIEW IF EXISTS cms.v_medio_publico;
        DROP VIEW IF EXISTS cms.v_noticias_publicadas;

        CREATE VIEW cms.v_noticias_publicadas AS
        SELECT n.pagina_id, vp.slug, vp.titulo, vp.resumen, vp.publicada_en,
               n.fecha_noticia, n.destacada, cn.codigo AS categoria, fm.path AS imagen_ruta,
               m.alt_defecto AS imagen_alt
          FROM cms.noticia n
          JOIN cms.v_pagina_publicada vp ON vp.pagina_id = n.pagina_id
          LEFT JOIN cms.categoria_noticia cn ON cn.id = n.categoria_noticia_id
          LEFT JOIN cms.medio m ON m.id = n.imagen_principal_id
          LEFT JOIN public.file_media fm ON fm.uuid = m.file_media_uuid
         ORDER BY n.fecha_noticia DESC;

        CREATE VIEW cms.v_medio_publico WITH (security_barrier = true) AS
        SELECT m.id, m.uuid, m.sitio_id, tm.codigo AS tipo_codigo, m.nombre, fm.mime_type AS mime, fm.size AS bytes,
               m.ancho_px, m.alto_px, m.alt_defecto, m.credito, m.licencia,
               ci.codigo AS idioma_codigo, fm.hash_sha256,
               fm.path AS clave_almacenamiento
          FROM cms.medio m
          JOIN public.file_media fm ON fm.uuid = m.file_media_uuid
          JOIN cms.tipo_medio tm ON tm.id = m.tipo_medio_id
          LEFT JOIN cms.idioma ci ON ci.id = m.idioma_id
         WHERE m.es_publico;

        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_lectura') THEN
                GRANT SELECT ON cms.v_noticias_publicadas, cms.v_medio_publico TO sede_lectura;
            END IF;
        END $$;
        SQL);
    }
};
