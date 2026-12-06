<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.3b · La mediateca del CMS se apoya en `file_media`, la tabla que ya centraliza los archivos del sistema.
 *
 * `cms.medio` repetía lo que `file_media` guarda (ruta, tipo, tamaño y hash), con dos fuentes de verdad para el mismo
 * archivo. Pasa a ser la ficha editorial del archivo en un sitio —nombre, texto alternativo por defecto, crédito,
 * licencia, dimensiones e idioma— y apunta a `file_media` con una clave foránea obligatoria. Los bytes, la ruta, el tipo
 * y el hash se leen de allí. Las dos vistas públicas que usaban esas columnas se rehacen con el mismo contenido.
 *
 * La tabla no tenía filas: ninguna ruta la escribía. Si las tiene (por ejemplo al volver a subir tras una bajada), cada ficha
 * se empareja con su archivo por la ruta; si alguna no tiene archivo en `file_media`, la migración falla antes de cambiar
 * nada en vez de inventarlo.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        DROP VIEW IF EXISTS cms.v_medio_publico;
        DROP VIEW IF EXISTS cms.v_noticias_publicadas;

        ALTER TABLE cms.medio ADD COLUMN "file_media_uuid" uuid;
        UPDATE cms.medio m SET file_media_uuid = fm.uuid FROM public.file_media fm WHERE fm.path = m.ruta;
        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM cms.medio WHERE file_media_uuid IS NULL) THEN
                RAISE EXCEPTION 'Hay fichas en cms.medio cuya ruta no está en public.file_media: súbelas con FilesMediaService antes de migrar'
                    USING ERRCODE = 'integrity_constraint_violation';
            END IF;
        END $$;
        ALTER TABLE cms.medio ALTER COLUMN "file_media_uuid" SET NOT NULL;
        ALTER TABLE cms.medio ADD CONSTRAINT medio_file_media_uuid_fkey FOREIGN KEY ("file_media_uuid") REFERENCES public.file_media(uuid) ON DELETE RESTRICT;
        ALTER TABLE cms.medio ADD CONSTRAINT medio_sitio_id_file_media_uuid_key UNIQUE ("sitio_id", "file_media_uuid");
        CREATE INDEX IF NOT EXISTS ix_cms_medio_file_media_uuid ON cms.medio ("file_media_uuid");
        COMMENT ON COLUMN cms.medio."file_media_uuid" IS 'Archivo de public.file_media que esta ficha describe; de allí salen la ruta, el tipo, el tamaño y el hash.';

        ALTER TABLE cms.medio DROP COLUMN "ruta", DROP COLUMN "mime", DROP COLUMN "bytes", DROP COLUMN "hash_sha256";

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

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP VIEW IF EXISTS cms.v_medio_publico;
        DROP VIEW IF EXISTS cms.v_noticias_publicadas;

        ALTER TABLE cms.medio ADD COLUMN "ruta" varchar(1000);
        ALTER TABLE cms.medio ADD COLUMN "mime" varchar(120);
        ALTER TABLE cms.medio ADD COLUMN "bytes" bigint;
        ALTER TABLE cms.medio ADD COLUMN "hash_sha256" varchar(64);
        UPDATE cms.medio m SET ruta = fm.path, mime = fm.mime_type, bytes = fm.size, hash_sha256 = fm.hash_sha256
          FROM public.file_media fm WHERE fm.uuid = m.file_media_uuid;
        ALTER TABLE cms.medio ALTER COLUMN "ruta" SET NOT NULL;
        ALTER TABLE cms.medio ALTER COLUMN "mime" SET NOT NULL;
        ALTER TABLE cms.medio ALTER COLUMN "bytes" SET NOT NULL;
        ALTER TABLE cms.medio ADD CONSTRAINT medio_bytes_check CHECK (bytes > 0);
        ALTER TABLE cms.medio ADD CONSTRAINT medio_hash_sha256_check CHECK (hash_sha256 ~ '^[0-9a-f]{64}$');
        ALTER TABLE cms.medio ADD CONSTRAINT medio_sitio_id_ruta_key UNIQUE ("sitio_id", "ruta");

        ALTER TABLE cms.medio DROP CONSTRAINT medio_sitio_id_file_media_uuid_key;
        ALTER TABLE cms.medio DROP CONSTRAINT medio_file_media_uuid_fkey;
        DROP INDEX IF EXISTS cms.ix_cms_medio_file_media_uuid;
        ALTER TABLE cms.medio DROP COLUMN "file_media_uuid";

        CREATE VIEW cms.v_noticias_publicadas AS
        SELECT n.pagina_id, vp.slug, vp.titulo, vp.resumen, vp.publicada_en,
               n.fecha_noticia, n.destacada, cn.codigo AS categoria, m.ruta AS imagen_ruta,
               m.alt_defecto AS imagen_alt
          FROM cms.noticia n
          JOIN cms.v_pagina_publicada vp ON vp.pagina_id = n.pagina_id
          LEFT JOIN cms.categoria_noticia cn ON cn.id = n.categoria_noticia_id
          LEFT JOIN cms.medio m ON m.id = n.imagen_principal_id
         ORDER BY n.fecha_noticia DESC;

        CREATE VIEW cms.v_medio_publico WITH (security_barrier = true) AS
        SELECT m.id, m.uuid, m.sitio_id, tm.codigo AS tipo_codigo, m.nombre, m.mime, m.bytes,
               m.ancho_px, m.alto_px, m.alt_defecto, m.credito, m.licencia,
               ci.codigo AS idioma_codigo, m.hash_sha256,
               m.ruta AS clave_almacenamiento
          FROM cms.medio m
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
