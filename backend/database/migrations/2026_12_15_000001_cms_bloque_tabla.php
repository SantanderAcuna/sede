<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.8 · Bloque de tabla.
 *
 * `texto_rico` descarta las tablas al sanear, así que las páginas que las tienen no podían pasar al CMS. Un tipo propio permite
 * exigir lo que hace accesible a una tabla (leyenda y títulos de columna, WCAG 1.3.1) en lugar de confiar en HTML escrito a mano.
 *
 * La vista pública y la función que impide dos subtipos en un bloque se rehacen completas: bajar las deja como estaban.
 */
return new class extends Migration
{
    private const EN_LA_VISTA = <<<'SQL'
    (SELECT jsonb_build_object('leyenda', bta.leyenda, 'columnas', bta.columnas,
                                             'encabezado_de_fila', bta.encabezado_de_fila, 'ordenable', bta.ordenable,
                                             'filas', COALESCE((SELECT jsonb_agg(tf.celdas ORDER BY tf.orden)
                                                  FROM cms.tabla_fila tf WHERE tf.tabla_bloque_id = bta.id), '[]'::jsonb))
                    FROM cms.bloque_tabla bta WHERE bta.bloque_id = b.id),
                 
    SQL;

    private const EN_LA_FUNCION = 'UNION ALL SELECT bloque_id FROM cms.bloque_tabla WHERE bloque_id = v_bloque';

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE TABLE cms.bloque_tabla (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "leyenda" varchar(250) NOT NULL,
            "columnas" jsonb NOT NULL CHECK (jsonb_typeof(columnas) = 'array' AND jsonb_array_length(columnas) BETWEEN 2 AND 8),
            "encabezado_de_fila" boolean NOT NULL DEFAULT true,
            "ordenable" boolean NOT NULL DEFAULT false
        );

        CREATE TABLE cms.tabla_fila (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "tabla_bloque_id" bigint NOT NULL REFERENCES cms.bloque_tabla(id) ON DELETE CASCADE,
            "celdas" jsonb NOT NULL CHECK (jsonb_typeof(celdas) = 'array'),
            "orden" smallint NOT NULL DEFAULT 0,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("tabla_bloque_id", "orden")
        );

        COMMENT ON TABLE cms.bloque_tabla IS 'Subtipo tabla de datos con leyenda y títulos de columna. | Fuente: Res.1519/2020 Anexo 1 CC9, CC11';
        COMMENT ON TABLE cms.tabla_fila IS 'Fila de un bloque de tabla; una celda de texto por columna.';

        CREATE CONSTRAINT TRIGGER trg_bloque_tabla_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_tabla DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();

        INSERT INTO cms.tipo_bloque(codigo,nombre,orden,fuente_legal) VALUES ('tabla','Tabla de datos',13,'Res.1519/2020 Anexo 1 CC9, CC11') ON CONFLICT (codigo) DO NOTHING;
        SQL);

        DB::unprepared($this->funcionDeUnSubtipo(self::EN_LA_FUNCION));
        DB::unprepared($this->vistaDeBloques(self::EN_LA_VISTA));
    }

    /** Falla si quedan bloques de tabla: borrarlos en silencio perdería contenido publicado. */
    public function down(): void
    {
        DB::unprepared($this->vistaDeBloques(''));
        DB::unprepared($this->funcionDeUnSubtipo(''));
        DB::unprepared(<<<'SQL'
        DELETE FROM cms.tipo_bloque WHERE codigo = 'tabla';
        DROP TABLE IF EXISTS cms.tabla_fila;
        DROP TABLE IF EXISTS cms.bloque_tabla;
        SQL);
    }

    private function funcionDeUnSubtipo(string $ramaDeTabla): string
    {
        return str_replace('__TABLA__', $ramaDeTabla, <<<'SQL'
        CREATE OR REPLACE FUNCTION cms.validar_subtipo_bloque() RETURNS trigger LANGUAGE plpgsql AS $$
        DECLARE
            v_bloque bigint;
            n integer;
        BEGIN
            IF TG_TABLE_NAME = 'bloque' THEN
                v_bloque := NEW.id;
            ELSIF TG_OP = 'DELETE' THEN
                v_bloque := OLD.bloque_id;
            ELSE
                v_bloque := NEW.bloque_id;
            END IF;
            SELECT count(*) INTO n FROM (
                SELECT bloque_id FROM cms.bloque_texto WHERE bloque_id = v_bloque
                UNION ALL SELECT bloque_id FROM cms.bloque_medio WHERE bloque_id = v_bloque
                UNION ALL SELECT bloque_id FROM cms.bloque_video WHERE bloque_id = v_bloque
                UNION ALL SELECT bloque_id FROM cms.bloque_galeria WHERE bloque_id = v_bloque
                UNION ALL SELECT bloque_id FROM cms.bloque_enlace WHERE bloque_id = v_bloque
                UNION ALL SELECT bloque_id FROM cms.bloque_acordeon WHERE bloque_id = v_bloque
                UNION ALL SELECT bloque_id FROM cms.bloque_lista WHERE bloque_id = v_bloque
                UNION ALL SELECT bloque_id FROM cms.bloque_aviso WHERE bloque_id = v_bloque
                UNION ALL SELECT bloque_id FROM cms.bloque_documento WHERE bloque_id = v_bloque
                UNION ALL SELECT bloque_id FROM cms.bloque_formulario WHERE bloque_id = v_bloque
            __TABLA__) s;
            IF n > 1 THEN
                RAISE EXCEPTION 'El bloque % tiene % subtipos; un bloque tiene exactamente un subtipo (5FN)', v_bloque, n
                    USING ERRCODE = 'integrity_constraint_violation';
            END IF;
            RETURN NULL;
        END $$;
        SQL);
    }

    private function vistaDeBloques(string $ramaDeTabla): string
    {
        return str_replace('__TABLA__', $ramaDeTabla, <<<'SQL'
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
                 __TABLA__'{}'::jsonb
               ) AS contenido
          FROM cms.bloque b
          JOIN cms.tipo_bloque tb ON tb.id = b.tipo_bloque_id
          JOIN cms.region r       ON r.id = b.region_id
         WHERE b.visible;
        SQL);
    }
};
