<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.1 · CMS editorial — Vistas de publicación y privilegios del rol de lectura (ADR-005).
 *
 * El DDL es el del paquete de elicitación (`04_BD_PostgreSQL18`), verificado con `cms_smoke.sql` (31 aserciones).
 * Se conserva tal cual para no divergir de la especificación: reglas de la base de datos (árbol sin ciclos,
 * portada única, una versión publicada por página e idioma, versiones inmutables) viven en disparadores.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE VIEW cms.v_pagina_publicada AS
        SELECT p.id                AS pagina_id,
               p.sitio_id,
               s.entidad_id,
               p.clave,
               p.tipo_pagina_id,
               tp.codigo           AS tipo_pagina,
               p.pagina_padre_id,
               p.es_inicio,
               p.orden,
               p.visible_mapa_sitio,
               v.id                AS version_id,
               v.idioma_id,
               i.codigo            AS idioma,
               r.slug,
               v.titulo,
               v.resumen,
               v.seo_titulo,
               v.seo_descripcion,
               v.seo_canonical,
               v.seo_robots,
               v.publicada_en,
               v.publicada_en       AS fecha_publicacion
          FROM cms.pagina p
          JOIN cms.sitio s             ON s.id = p.sitio_id AND s.activo
          JOIN cms.tipo_pagina tp      ON tp.id = p.tipo_pagina_id
          JOIN cms.pagina_version v    ON v.pagina_id = p.id AND v.es_publicada AND v.retirado_en IS NULL
          JOIN cms.idioma i            ON i.id = v.idioma_id
          LEFT JOIN cms.pagina_ruta r  ON r.pagina_id = p.id AND r.idioma_id = v.idioma_id
                                      AND r.es_canonica AND r.es_actual
         WHERE p.activa;

        CREATE VIEW cms.v_mapa_sitio AS
        WITH RECURSIVE arbol AS (
            SELECT p.id, p.pagina_padre_id, p.orden, p.clave,
                   1 AS nivel,
                   p.clave::text AS ruta,
                   (ARRAY[p.orden, p.id]) AS orden_ruta
              FROM cms.pagina p
             WHERE p.pagina_padre_id IS NULL AND p.visible_mapa_sitio AND p.activa
            UNION ALL
            SELECT h.id, h.pagina_padre_id, h.orden, h.clave,
                   a.nivel + 1,
                   (a.ruta || '/'::text || h.clave::text)::text,
                   (a.orden_ruta || h.orden || h.id)
              FROM cms.pagina h
              JOIN arbol a ON h.pagina_padre_id = a.id
             WHERE h.visible_mapa_sitio AND h.activa AND a.nivel < 8
        )
        SELECT a.id AS pagina_id, a.pagina_padre_id, a.nivel, a.clave, a.ruta, a.orden_ruta,
               vp.titulo, vp.slug, vp.idioma_id
          FROM arbol a
          LEFT JOIN cms.v_pagina_publicada vp ON vp.pagina_id = a.id
         ORDER BY a.orden_ruta;

        CREATE VIEW cms.v_menu_publicado AS
        SELECT m.id AS menu_id, m.sitio_id, um.codigo AS ubicacion, m.clave AS menu,
               mi.id AS menu_item_id, mi.menu_item_padre_id, mi.orden,
               mi.etiqueta, mi.url_externa, mi.target, mi.rel, mi.icono,
               mi.pagina_id, vp.slug, vp.titulo AS pagina_titulo, vp.idioma_id
          FROM cms.menu m
          JOIN cms.ubicacion_menu um  ON um.id = m.ubicacion_menu_id
          JOIN cms.menu_item mi       ON mi.menu_id = m.id
          LEFT JOIN cms.v_pagina_publicada vp ON vp.pagina_id = mi.pagina_id
         WHERE m.es_visible AND mi.es_visible AND m.retirado_en IS NULL AND mi.retirado_en IS NULL
           AND (mi.vigente_desde IS NULL OR mi.vigente_desde <= CURRENT_DATE)
           AND (mi.vigente_hasta IS NULL OR mi.vigente_hasta >= CURRENT_DATE)
           -- un ítem interno solo se publica si su página está publicada; los externos no dependen
           AND (mi.pagina_id IS NULL OR vp.pagina_id IS NOT NULL);

        CREATE VIEW cms.v_pie_publicado AS
        SELECT pp.id AS pie_pagina_id, pp.sitio_id, pp.entidad_id, pp.nombre_entidad, pp.nit,
               pp.direccion, pp.departamento, pp.municipio_distrito,
               pp.logo_portal_id, pp.logo_marca_pais_id,
               pp.url_mapa_sitio, pp.url_mapa_sitio_xml, pp.texto_legal,
               pp.fecha_publicacion AS publicada_en,
               jsonb_build_object(
                 'columnas', COALESCE((
                     SELECT jsonb_agg(jsonb_build_object(
                                'titulo', pc.titulo,
                                'ubicacion', up.codigo,
                                'orden', pc.orden,
                                'enlaces', COALESCE((
                                    SELECT jsonb_agg(jsonb_build_object('etiqueta', pe.etiqueta,
                                                                        'url', COALESCE(pe.url, vp.slug),
                                                                        'orden', pe.orden)
                                                     ORDER BY pe.orden)
                                      FROM cms.pie_enlace pe
                                      LEFT JOIN cms.v_pagina_publicada vp ON vp.pagina_id = pe.pagina_id
                                     WHERE pe.pie_columna_id = pc.id), '[]'::jsonb)
                                ) ORDER BY pc.orden)
                       FROM cms.pie_columna pc
                       JOIN cms.ubicacion_pie up ON up.id = pc.ubicacion_pie_id
                      WHERE pc.pie_pagina_id = pp.id), '[]'::jsonb),
                 'contactos', COALESCE((
                     SELECT jsonb_agg(jsonb_build_object('tipo', tc.codigo, 'etiqueta', pcon.etiqueta,
                                                         'valor', pcon.valor, 'orden', pcon.orden)
                                      ORDER BY pcon.orden)
                       FROM cms.pie_contacto pcon
                       JOIN cms.tipo_contacto tc ON tc.id = pcon.tipo_contacto_id
                      WHERE pcon.pie_pagina_id = pp.id), '[]'::jsonb),
                 'redes', COALESCE((
                     SELECT jsonb_agg(jsonb_build_object('red', rs.codigo, 'url', prs.url,
                                                         'etiqueta', prs.etiqueta, 'orden', prs.orden)
                                      ORDER BY prs.orden)
                       FROM cms.pie_red_social prs
                       JOIN ref.redes_sociales rs ON rs.id = prs.red_id
                      WHERE prs.pie_pagina_id = pp.id), '[]'::jsonb)
               ) AS contenido
          FROM cms.pie_pagina pp
         WHERE pp.habilitado AND pp.retirado_en IS NULL;

        CREATE VIEW cms.v_entidad_publicada AS
        SELECT de.entidad_id, de.sitio_id, tc.codigo AS tipo_dato, tc.nombre AS tipo_dato_nombre,
               fd.codigo AS formato, de.valor, de.orden
          FROM cms.dato_entidad de
          JOIN cms.tipo_dato_entidad tc ON tc.id = de.tipo_dato_id
          JOIN cms.formato_dato fd      ON fd.id = de.formato_id
         WHERE de.es_publico AND de.retirado_en IS NULL
         ORDER BY de.orden;

        CREATE VIEW cms.v_bloques_publicados AS
        SELECT b.id AS bloque_id, b.pagina_version_id, tb.codigo AS tipo_bloque,
               r.codigo AS region, b.orden, b.visible, b.clase_css, b.ancla,
               COALESCE(
                 (SELECT jsonb_build_object('html', bt.html, 'texto_plano', bt.texto_plano,
                                             'nivel_encabezado', bt.nivel_encabezado)
                    FROM cms.bloque_texto bt WHERE bt.bloque_id = b.id),
                 (SELECT jsonb_build_object('medio_id', bm.medio_id, 'alt', bm.alt, 'pie', bm.pie,
                                             'es_decorativo', bm.es_decorativo, 'enlace_url', bm.enlace_url)
                    FROM cms.bloque_medio bm WHERE bm.bloque_id = b.id),
                 (SELECT jsonb_build_object('medio_id', bv.medio_id, 'url_externa', bv.url_externa,
                                             'subtitulos_url', bv.subtitulos_url,
                                             'audiodescripcion_url', bv.audiodescripcion_url,
                                             'guion_texto', bv.guion_texto,
                                             'lengua_senas_url', bv.lengua_senas_url)
                    FROM cms.bloque_video bv WHERE bv.bloque_id = b.id),
                 (SELECT jsonb_build_object('titulo', bg.titulo, 'columnas', bg.columnas)
                    FROM cms.bloque_galeria bg WHERE bg.bloque_id = b.id),
                 (SELECT jsonb_build_object('etiqueta', be.etiqueta, 'url', be.url,
                                             'pagina_destino_id', be.pagina_destino_id,
                                             'target', be.target)
                    FROM cms.bloque_enlace be WHERE be.bloque_id = b.id),
                 (SELECT jsonb_build_object('titulo', ba.titulo,
                                             'items', COALESCE((SELECT jsonb_agg(jsonb_build_object(
                                                         'titulo', ai.titulo, 'html', ai.contenido_html,
                                                         'orden', ai.orden) ORDER BY ai.orden)
                                                  FROM cms.acordeon_item ai
                                                 WHERE ai.acordeon_bloque_id = ba.bloque_id), '[]'::jsonb))
                    FROM cms.bloque_acordeon ba WHERE ba.bloque_id = b.id),
                 (SELECT jsonb_build_object('titulo', bl.titulo, 'tipo_pagina_filtro_id', bl.tipo_pagina_filtro_id,
                                             'limite', bl.limite, 'orden', bl.orden)
                    FROM cms.bloque_lista bl WHERE bl.bloque_id = b.id),
                 (SELECT jsonb_build_object('tipo_aviso_id', bav.tipo_aviso_id, 'mensaje', bav.mensaje,
                                             'vigente_desde', bav.vigente_desde, 'vigente_hasta', bav.vigente_hasta)
                    FROM cms.bloque_aviso bav WHERE bav.bloque_id = b.id),
                 (SELECT jsonb_build_object('documento_id', bd.documento_id, 'etiqueta', bd.etiqueta,
                                             'formato', bd.formato, 'es_accesible', bd.es_accesible)
                    FROM cms.bloque_documento bd WHERE bd.bloque_id = b.id),
                 (SELECT jsonb_build_object('formulario_id', bf.formulario_id)
                    FROM cms.bloque_formulario bf WHERE bf.bloque_id = b.id),
                 '{}'::jsonb
               ) AS contenido
          FROM cms.bloque b
          JOIN cms.tipo_bloque tb ON tb.id = b.tipo_bloque_id
          JOIN cms.region r       ON r.id = b.region_id
         WHERE b.visible;

        CREATE VIEW cms.v_contenido_publicado AS
        SELECT vp.pagina_id, vp.slug, vp.idioma, vp.titulo,
               b.region, b.tipo_bloque, b.orden, b.ancla, b.contenido
          FROM cms.v_pagina_publicada vp
          JOIN cms.v_bloques_publicados b ON b.pagina_version_id = vp.version_id
         ORDER BY vp.pagina_id, b.orden;

        CREATE VIEW cms.v_sitios_publicados AS
        SELECT s.id AS sitio_id, s.entidad_id, ts.codigo AS tipo_sitio,
               s.nombre, s.slug, s.dominio_principal, s.url_base,
               s.dependencia_id, d.nombre AS dependencia,
               s.sitio_padre_id, s.activo
          FROM cms.sitio s
          JOIN cms.tipo_sitio ts      ON ts.id = s.tipo_sitio_id
          LEFT JOIN ent.dependencia d ON d.id = s.dependencia_id
         WHERE s.activo;

        CREATE VIEW cms.v_noticias_publicadas AS
        SELECT n.pagina_id, vp.slug, vp.titulo, vp.resumen, vp.publicada_en,
               n.fecha_noticia, n.destacada, cn.codigo AS categoria, m.ruta AS imagen_ruta,
               m.alt_defecto AS imagen_alt
          FROM cms.noticia n
          JOIN cms.v_pagina_publicada vp ON vp.pagina_id = n.pagina_id
          LEFT JOIN cms.categoria_noticia cn ON cn.id = n.categoria_noticia_id
          LEFT JOIN cms.medio m ON m.id = n.imagen_principal_id
         ORDER BY n.fecha_noticia DESC;

        CREATE OR REPLACE VIEW cms.v_medio_publico WITH (security_barrier = true) AS
        SELECT m.id, m.uuid, m.sitio_id, tm.codigo AS tipo_codigo, m.nombre, m.mime, m.bytes,
               m.ancho_px, m.alto_px, m.alt_defecto, m.credito, m.licencia,
               ci.codigo AS idioma_codigo, m.hash_sha256,
               m.ruta AS clave_almacenamiento
          FROM cms.medio m
          JOIN cms.tipo_medio tm ON tm.id = m.tipo_medio_id
          LEFT JOIN cms.idioma ci ON ci.id = m.idioma_id
         WHERE m.es_publico;

        -- ADR-005: el rol de lectura NO tiene privilegios sobre las tablas del CMS; solo lee las vistas de publicación.
        -- Las vistas se ejecutan con los privilegios de su dueño (sin security_invoker), que es lo que permite ese aislamiento.
        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_app') THEN
                GRANT USAGE ON SCHEMA cms TO sede_app, sede_lectura;
                GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA cms TO sede_app;
                GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA cms TO sede_app;
                REVOKE ALL ON ALL TABLES IN SCHEMA cms FROM sede_lectura;
                GRANT SELECT ON cms.v_pagina_publicada, cms.v_mapa_sitio, cms.v_menu_publicado, cms.v_pie_publicado, cms.v_entidad_publicada, cms.v_bloques_publicados, cms.v_contenido_publicado, cms.v_noticias_publicadas, cms.v_medio_publico TO sede_lectura;
            END IF;
        END $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP VIEW IF EXISTS cms.v_medio_publico;
        DROP VIEW IF EXISTS cms.v_noticias_publicadas;
        DROP VIEW IF EXISTS cms.v_sitios_publicados;
        DROP VIEW IF EXISTS cms.v_contenido_publicado;
        DROP VIEW IF EXISTS cms.v_bloques_publicados;
        DROP VIEW IF EXISTS cms.v_entidad_publicada;
        DROP VIEW IF EXISTS cms.v_pie_publicado;
        DROP VIEW IF EXISTS cms.v_menu_publicado;
        DROP VIEW IF EXISTS cms.v_mapa_sitio;
        DROP VIEW IF EXISTS cms.v_pagina_publicada;
        SQL);
    }
};
