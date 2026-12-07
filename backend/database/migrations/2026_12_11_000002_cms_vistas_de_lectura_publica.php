<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.4a · Vistas de lectura pública que completan las de F7.1 (ADR-005).
 *
 * El sitio público lee solo vistas. Las del paquete dejaban huecos para servir páginas de verdad: el contenido de los
 * bloques traía identificadores internos (en vez de uuid, códigos y rutas) y le faltaban los datos de la galería, los
 * formularios y los enlaces; no había vista de avisos vigentes, de redirecciones ni de las rutas anteriores de una página.
 * Aquí se rehace `v_bloques_publicados` con contenido completo y sin identificadores internos, y se agregan las tres
 * vistas que faltaban.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE VIEW cms.v_bloques_publicados AS
        SELECT b.id AS bloque_id, b.pagina_version_id, tb.codigo AS tipo_bloque,
               r.codigo AS region, b.orden, b.visible, b.clase_css, b.ancla,
               COALESCE(
                 (SELECT jsonb_build_object('html', bt.html, 'nivel_encabezado', bt.nivel_encabezado)
                    FROM cms.bloque_texto bt WHERE bt.bloque_id = b.id),
                 (SELECT jsonb_build_object('medio_uuid', m.uuid, 'alt', bm.alt, 'pie', bm.pie,
                                             'es_decorativo', bm.es_decorativo, 'enlace_url', bm.enlace_url)
                    FROM cms.bloque_medio bm JOIN cms.medio m ON m.id = bm.medio_id AND m.es_publico
                   WHERE bm.bloque_id = b.id),
                 (SELECT jsonb_build_object('medio_uuid', m.uuid, 'url_externa', bv.url_externa, 'proveedor', bv.proveedor,
                                             'tiene_subtitulos', bv.tiene_subtitulos, 'subtitulos_url', bv.subtitulos_url,
                                             'audiodescripcion_url', bv.audiodescripcion_url,
                                             'guion_texto', bv.guion_texto, 'lengua_senas_url', bv.lengua_senas_url,
                                             'duracion_seg', bv.duracion_seg)
                    FROM cms.bloque_video bv LEFT JOIN cms.medio m ON m.id = bv.medio_id AND m.es_publico
                   WHERE bv.bloque_id = b.id),
                 (SELECT jsonb_build_object('titulo', bg.titulo, 'columnas', bg.columnas,
                                             'items', COALESCE((SELECT jsonb_agg(jsonb_build_object(
                                                         'medio_uuid', m.uuid, 'alt', gi.alt, 'pie', gi.pie) ORDER BY gi.orden)
                                                  FROM cms.galeria_item gi JOIN cms.medio m ON m.id = gi.medio_id AND m.es_publico
                                                 WHERE gi.galeria_bloque_id = bg.id), '[]'::jsonb))
                    FROM cms.bloque_galeria bg WHERE bg.bloque_id = b.id),
                 (SELECT jsonb_build_object('tipo_enlace', te.codigo, 'etiqueta', be.etiqueta, 'url', be.url,
                                             'pagina_slug', (SELECT vp.slug FROM cms.v_pagina_publicada vp WHERE vp.pagina_id = be.pagina_destino_id LIMIT 1),
                                             'target', be.target, 'rel', be.rel, 'descripcion', be.descripcion)
                    FROM cms.bloque_enlace be JOIN cms.tipo_enlace te ON te.id = be.tipo_enlace_id
                   WHERE be.bloque_id = b.id),
                 (SELECT jsonb_build_object('titulo', ba.titulo, 'permite_multiples_abiertos', ba.permite_multiples_abiertos,
                                             'items', COALESCE((SELECT jsonb_agg(jsonb_build_object(
                                                         'titulo', ai.titulo, 'html', ai.contenido_html,
                                                         'abierto_por_defecto', ai.abierto_por_defecto) ORDER BY ai.orden)
                                                  FROM cms.acordeon_item ai
                                                 WHERE ai.acordeon_bloque_id = ba.id), '[]'::jsonb))
                    FROM cms.bloque_acordeon ba WHERE ba.bloque_id = b.id),
                 (SELECT jsonb_build_object('titulo', bl.titulo, 'tipo_pagina', tp.codigo, 'categoria_noticia', cn.codigo,
                                             'limite', bl.limite, 'orden', bl.orden,
                                             'ver_mas_slug', (SELECT vp.slug FROM cms.v_pagina_publicada vp WHERE vp.pagina_id = bl.pagina_ver_mas_id LIMIT 1))
                    FROM cms.bloque_lista bl
                    LEFT JOIN cms.tipo_pagina tp ON tp.id = bl.tipo_pagina_filtro_id
                    LEFT JOIN cms.categoria_noticia cn ON cn.id = bl.categoria_noticia_id
                   WHERE bl.bloque_id = b.id),
                 (SELECT jsonb_build_object('tipo_aviso', ta.codigo, 'mensaje', bav.mensaje,
                                             'vigente_desde', bav.vigente_desde, 'vigente_hasta', bav.vigente_hasta,
                                             'url_destino', bav.url_destino)
                    FROM cms.bloque_aviso bav JOIN cms.tipo_aviso ta ON ta.id = bav.tipo_aviso_id
                   WHERE bav.bloque_id = b.id),
                 (SELECT jsonb_build_object('documento_slug', d.slug, 'etiqueta', bd.etiqueta, 'formato', bd.formato,
                                             'peso_bytes', bd.peso_bytes, 'es_accesible', bd.es_accesible)
                    FROM cms.bloque_documento bd JOIN doc.documento d ON d.id = bd.documento_id
                   WHERE bd.bloque_id = b.id AND d.fecha_publicacion IS NOT NULL AND d.retirado_en IS NULL),
                 (SELECT jsonb_build_object('clave', f.clave, 'nombre', f.nombre, 'accion', f.accion, 'metodo', f.metodo,
                                             'mensaje_exito', f.mensaje_exito, 'mensaje_error', f.mensaje_error,
                                             'campos', COALESCE((SELECT jsonb_agg(jsonb_build_object(
                                                         'nombre', fc.nombre, 'tipo', tc.codigo, 'etiqueta', fc.etiqueta,
                                                         'ayuda', fc.ayuda, 'requerido', fc.requerido,
                                                         'patron_validacion', fc.patron_validacion, 'mensaje_error', fc.mensaje_error,
                                                         'valor_defecto', fc.valor_defecto,
                                                         'opciones', COALESCE((SELECT jsonb_agg(jsonb_build_object('valor', co.valor, 'etiqueta', co.etiqueta) ORDER BY co.orden)
                                                                       FROM cms.campo_opcion co WHERE co.campo_id = fc.id), '[]'::jsonb)
                                                       ) ORDER BY fc.orden)
                                                  FROM cms.formulario_campo fc JOIN cms.tipo_campo tc ON tc.id = fc.tipo_campo_id
                                                 WHERE fc.formulario_id = f.id), '[]'::jsonb))
                    FROM cms.bloque_formulario bf JOIN cms.formulario f ON f.id = bf.formulario_id AND f.activo
                   WHERE bf.bloque_id = b.id),
                 '{}'::jsonb
               ) AS contenido
          FROM cms.bloque b
          JOIN cms.tipo_bloque tb ON tb.id = b.tipo_bloque_id
          JOIN cms.region r       ON r.id = b.region_id
         WHERE b.visible;

        CREATE VIEW cms.v_ruta_publica AS
        SELECT r.sitio_id, i.codigo AS idioma, r.slug, r.es_canonica, r.es_actual, vp.slug AS slug_canonico
          FROM cms.pagina_ruta r
          JOIN cms.idioma i ON i.id = r.idioma_id
          JOIN cms.v_pagina_publicada vp ON vp.pagina_id = r.pagina_id AND vp.idioma_id = r.idioma_id;

        CREATE VIEW cms.v_avisos_vigentes AS
        SELECT a.sitio_id, ta.codigo AS tipo_aviso, a.mensaje, a.url_destino, a.ubicacion, a.vigente_desde, a.vigente_hasta
          FROM cms.aviso_sitio a
          JOIN cms.tipo_aviso ta ON ta.id = a.tipo_aviso_id
         WHERE a.es_visible AND a.retirado_en IS NULL
           AND (a.vigente_desde IS NULL OR a.vigente_desde <= clock_timestamp())
           AND (a.vigente_hasta IS NULL OR a.vigente_hasta >= clock_timestamp());

        CREATE VIEW cms.v_redirecciones_activas AS
        SELECT rd.sitio_id, rd.origen, rd.destino, tr.codigo AS tipo
          FROM cms.redireccion rd
          JOIN cms.tipo_redireccion tr ON tr.id = rd.tipo_redireccion_id
         WHERE rd.es_activa;

        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_lectura') THEN
                GRANT SELECT ON cms.v_ruta_publica, cms.v_avisos_vigentes, cms.v_redirecciones_activas TO sede_lectura;
            END IF;
        END $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP VIEW IF EXISTS cms.v_redirecciones_activas;
        DROP VIEW IF EXISTS cms.v_avisos_vigentes;
        DROP VIEW IF EXISTS cms.v_ruta_publica;

        CREATE OR REPLACE VIEW cms.v_bloques_publicados AS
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
        SQL);
    }
};
