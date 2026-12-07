<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.1 · CMS editorial — Bloques tipados: superclase, diez subtipos y sus ítems.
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
            ) s;
            IF n > 1 THEN
                RAISE EXCEPTION 'El bloque % tiene % subtipos; un bloque tiene exactamente un subtipo (5FN)', v_bloque, n
                    USING ERRCODE = 'integrity_constraint_violation';
            END IF;
            RETURN NULL;
        END $$;

        CREATE OR REPLACE FUNCTION cms.bloquear_bloque_publicado() RETURNS trigger LANGUAGE plpgsql AS $$
        DECLARE
            v_version bigint;
            v_publicada boolean;
        BEGIN
            v_version := CASE WHEN TG_OP = 'DELETE' THEN OLD.pagina_version_id ELSE NEW.pagina_version_id END;
            SELECT es_publicada INTO v_publicada FROM cms.pagina_version WHERE id = v_version;
            IF v_publicada THEN
                RAISE EXCEPTION 'La versión % está publicada: sus bloques no se modifican ni eliminan (Res.1519/2020 art. 5). Cree una versión nueva.', v_version
                    USING ERRCODE = 'restrict_violation';
            END IF;
            RETURN CASE WHEN TG_OP = 'DELETE' THEN OLD ELSE NEW END;
        END $$;

        -- Tablas
        CREATE TABLE cms.bloque (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "pagina_version_id" bigint NOT NULL REFERENCES cms.pagina_version(id) ON DELETE CASCADE,
            "tipo_bloque_id" bigint NOT NULL REFERENCES cms.tipo_bloque(id) ON DELETE RESTRICT,
            "region_id" bigint NOT NULL REFERENCES cms.region(id) ON DELETE RESTRICT,
            "orden" smallint NOT NULL DEFAULT 0,
            "visible" boolean NOT NULL DEFAULT true,
            "clase_css" varchar(200),
            "ancla" varchar(80) CHECK (ancla IS NULL OR ancla ~ '^[a-z0-9-]+$'),
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("pagina_version_id", "region_id", "orden"),
            CONSTRAINT ck_bloque_orden CHECK (orden >= 0)
        );

        CREATE TABLE cms.bloque_texto (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "html" text NOT NULL,
            "texto_plano" text NOT NULL,
            "nivel_encabezado" smallint NOT NULL DEFAULT 2 CHECK (nivel_encabezado between 1 and 6),
            "idioma_contenido_id" bigint REFERENCES cms.idioma(id) ON DELETE RESTRICT
        );

        CREATE TABLE cms.bloque_medio (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "medio_id" bigint NOT NULL REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "alt" text NOT NULL,
            "pie" varchar(300),
            "es_decorativo" boolean NOT NULL DEFAULT false,
            "enlace_url" varchar(1000),
            "permite_control_reproduccion" boolean NOT NULL DEFAULT true,
            CONSTRAINT ck_alt_decorativo CHECK ((es_decorativo AND alt = '') OR (NOT es_decorativo AND length(btrim(alt)) > 0))
        );

        CREATE TABLE cms.bloque_video (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "medio_id" bigint REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "url_externa" varchar(1000),
            "proveedor" varchar(60) CHECK (proveedor IS NULL OR proveedor in ('youtube','vimeo','propio','otro')),
            "tiene_subtitulos" boolean NOT NULL DEFAULT false,
            "subtitulos_url" varchar(1000),
            "tiene_audiodescripcion" boolean NOT NULL DEFAULT false,
            "audiodescripcion_url" varchar(1000),
            "guion_texto" text,
            "lengua_senas_url" varchar(1000),
            "autoplay" boolean NOT NULL DEFAULT false,
            "duracion_seg" integer CHECK (duracion_seg IS NULL OR duracion_seg > 0),
            CONSTRAINT ck_video_fuente CHECK (medio_id IS NOT NULL OR url_externa IS NOT NULL),
            CONSTRAINT ck_video_subtitulos_url CHECK (NOT tiene_subtitulos OR subtitulos_url IS NOT NULL)
        );

        CREATE TABLE cms.bloque_galeria (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "titulo" varchar(200),
            "columnas" smallint NOT NULL DEFAULT 3 CHECK (columnas between 1 and 6)
        );

        CREATE TABLE cms.galeria_item (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "galeria_bloque_id" bigint NOT NULL REFERENCES cms.bloque_galeria(id) ON DELETE CASCADE,
            "medio_id" bigint NOT NULL REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "alt" text NOT NULL,
            "pie" varchar(300),
            "orden" smallint NOT NULL DEFAULT 0,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("galeria_bloque_id", "orden")
        );

        CREATE TABLE cms.bloque_enlace (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "tipo_enlace_id" bigint NOT NULL REFERENCES cms.tipo_enlace(id) ON DELETE RESTRICT,
            "pagina_destino_id" bigint REFERENCES cms.pagina(id) ON DELETE RESTRICT,
            "etiqueta" varchar(200) NOT NULL,
            "url" varchar(1000),
            "target" varchar(10) NOT NULL DEFAULT '_self' CHECK (target in ('_self','_blank')),
            "rel" varchar(60),
            "descripcion" varchar(500),
            CONSTRAINT ck_enlace_destino CHECK (url IS NOT NULL OR pagina_destino_id IS NOT NULL)
        );

        CREATE TABLE cms.bloque_acordeon (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "titulo" varchar(250),
            "permite_multiples_abiertos" boolean NOT NULL DEFAULT true
        );

        CREATE TABLE cms.acordeon_item (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "acordeon_bloque_id" bigint NOT NULL REFERENCES cms.bloque_acordeon(id) ON DELETE CASCADE,
            "titulo" varchar(250) NOT NULL,
            "contenido_html" text NOT NULL,
            "orden" smallint NOT NULL DEFAULT 0,
            "abierto_por_defecto" boolean NOT NULL DEFAULT false,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("acordeon_bloque_id", "orden")
        );

        CREATE TABLE cms.bloque_lista (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "titulo" varchar(200),
            "tipo_pagina_filtro_id" bigint REFERENCES cms.tipo_pagina(id) ON DELETE RESTRICT,
            "categoria_noticia_id" bigint REFERENCES cms.categoria_noticia(id) ON DELETE RESTRICT,
            "limite" smallint NOT NULL DEFAULT 6 CHECK (limite between 1 and 50),
            "orden" varchar(20) NOT NULL DEFAULT 'publicada_en_desc' CHECK (orden in ('publicada_en_desc','publicada_en_asc','orden','titulo')),
            "pagina_ver_mas_id" bigint REFERENCES cms.pagina(id) ON DELETE RESTRICT
        );

        CREATE TABLE cms.bloque_aviso (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "tipo_aviso_id" bigint NOT NULL REFERENCES cms.tipo_aviso(id) ON DELETE RESTRICT,
            "mensaje" text NOT NULL,
            "vigente_desde" timestamptz,
            "vigente_hasta" timestamptz,
            "url_destino" varchar(1000),
            CONSTRAINT ck_aviso_vigencia CHECK (vigente_hasta IS NULL OR vigente_desde IS NULL OR vigente_hasta >= vigente_desde)
        );

        CREATE TABLE cms.bloque_documento (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "documento_id" bigint NOT NULL REFERENCES doc.documento(id) ON DELETE RESTRICT,
            "etiqueta" varchar(250) NOT NULL,
            "formato" varchar(20),
            "peso_bytes" bigint CHECK (peso_bytes IS NULL OR peso_bytes > 0),
            "idioma_id" bigint REFERENCES cms.idioma(id) ON DELETE RESTRICT,
            "es_accesible" boolean NOT NULL DEFAULT true
        );

        CREATE TABLE cms.bloque_formulario (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "bloque_id" bigint NOT NULL UNIQUE REFERENCES cms.bloque(id) ON DELETE CASCADE,
            "formulario_id" bigint NOT NULL REFERENCES cms.formulario(id) ON DELETE RESTRICT
        );

        -- Índices
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_pagina_version_id ON cms.bloque ("pagina_version_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_tipo_bloque_id ON cms.bloque ("tipo_bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_region_id ON cms.bloque ("region_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_created_by ON cms.bloque ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_updated_by ON cms.bloque ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_acordeon_bloque_id ON cms.bloque_acordeon ("bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_acordeon_item_acordeon_bloque_id ON cms.acordeon_item ("acordeon_bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_aviso_bloque_id ON cms.bloque_aviso ("bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_aviso_tipo_aviso_id ON cms.bloque_aviso ("tipo_aviso_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_documento_bloque_id ON cms.bloque_documento ("bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_documento_documento_id ON cms.bloque_documento ("documento_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_documento_idioma_id ON cms.bloque_documento ("idioma_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_enlace_bloque_id ON cms.bloque_enlace ("bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_enlace_tipo_enlace_id ON cms.bloque_enlace ("tipo_enlace_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_enlace_pagina_destino_id ON cms.bloque_enlace ("pagina_destino_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_formulario_bloque_id ON cms.bloque_formulario ("bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_formulario_formulario_id ON cms.bloque_formulario ("formulario_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_galeria_bloque_id ON cms.bloque_galeria ("bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_lista_bloque_id ON cms.bloque_lista ("bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_lista_tipo_pagina_filtro_id ON cms.bloque_lista ("tipo_pagina_filtro_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_lista_categoria_noticia_id ON cms.bloque_lista ("categoria_noticia_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_lista_pagina_ver_mas_id ON cms.bloque_lista ("pagina_ver_mas_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_medio_bloque_id ON cms.bloque_medio ("bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_medio_medio_id ON cms.bloque_medio ("medio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_texto_bloque_id ON cms.bloque_texto ("bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_texto_idioma_contenido_id ON cms.bloque_texto ("idioma_contenido_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_video_bloque_id ON cms.bloque_video ("bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_bloque_video_medio_id ON cms.bloque_video ("medio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_galeria_item_galeria_bloque_id ON cms.galeria_item ("galeria_bloque_id");
        CREATE INDEX IF NOT EXISTS ix_cms_galeria_item_medio_id ON cms.galeria_item ("medio_id");

        -- Disparadores
        CREATE TRIGGER trg_bloque_upd BEFORE UPDATE ON cms.bloque FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE CONSTRAINT TRIGGER trg_bloque_un_subtipo AFTER INSERT OR UPDATE ON cms.bloque DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE CONSTRAINT TRIGGER trg_bloque_texto_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_texto DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE CONSTRAINT TRIGGER trg_bloque_medio_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_medio DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE CONSTRAINT TRIGGER trg_bloque_video_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_video DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE CONSTRAINT TRIGGER trg_bloque_galeria_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_galeria DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE CONSTRAINT TRIGGER trg_bloque_enlace_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_enlace DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE CONSTRAINT TRIGGER trg_bloque_acordeon_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_acordeon DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE CONSTRAINT TRIGGER trg_bloque_lista_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_lista DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE CONSTRAINT TRIGGER trg_bloque_aviso_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_aviso DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE CONSTRAINT TRIGGER trg_bloque_documento_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_documento DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE CONSTRAINT TRIGGER trg_bloque_formulario_un_subtipo AFTER INSERT OR UPDATE OR DELETE ON cms.bloque_formulario DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION cms.validar_subtipo_bloque();
        CREATE TRIGGER trg_bloque_inmutable BEFORE INSERT OR UPDATE OR DELETE ON cms.bloque FOR EACH ROW EXECUTE FUNCTION cms.bloquear_bloque_publicado();
        CREATE TRIGGER trg_bloque_audit AFTER INSERT OR UPDATE OR DELETE ON cms.bloque FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();

        -- Comentarios de trazabilidad
        COMMENT ON TABLE cms.bloque IS 'Superclase de bloque de contenido de una versión de página. | Fuente: Res.1519/2020 Anexo 1 CC8, CC9, CC10, CC11, CC14; matriz filas 9, 11, 12';
        COMMENT ON COLUMN cms.bloque."pagina_version_id" IS 'Columna pagina_version_id de cms.bloque.';
        COMMENT ON COLUMN cms.bloque."tipo_bloque_id" IS 'Columna tipo_bloque_id de cms.bloque.';
        COMMENT ON COLUMN cms.bloque."region_id" IS 'Columna region_id de cms.bloque.';
        COMMENT ON COLUMN cms.bloque."orden" IS 'ITA filas 9,11 | Res.1519/2020 Anexo 1 CC8, CC11, CC14';
        COMMENT ON COLUMN cms.bloque."visible" IS 'Columna visible de cms.bloque.';
        COMMENT ON COLUMN cms.bloque."clase_css" IS 'Columna clase_css de cms.bloque.';
        COMMENT ON COLUMN cms.bloque."ancla" IS 'Columna ancla de cms.bloque.';
        COMMENT ON COLUMN cms.bloque."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.bloque."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.bloque."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.bloque."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.bloque."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.bloque."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.bloque_acordeon IS 'Subtipo acordeón de preguntas o secciones. | Fuente: Res.1519/2020 Anexo 1 CC8, CC9, CC16-CC17; matriz filas 9, 10, 11';
        COMMENT ON COLUMN cms.bloque_acordeon."bloque_id" IS 'Columna bloque_id de cms.bloque_acordeon.';
        COMMENT ON COLUMN cms.bloque_acordeon."titulo" IS 'Columna titulo de cms.bloque_acordeon.';
        COMMENT ON COLUMN cms.bloque_acordeon."permite_multiples_abiertos" IS 'Columna permite_multiples_abiertos de cms.bloque_acordeon.';
        COMMENT ON COLUMN cms.bloque_acordeon."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.acordeon_item IS 'Elemento de un acordeón. | Fuente: Res.1519/2020 Anexo 1 CC8, CC13, CC15; matriz filas 9, 10, 11, 13';
        COMMENT ON COLUMN cms.acordeon_item."acordeon_bloque_id" IS 'Columna acordeon_bloque_id de cms.acordeon_item.';
        COMMENT ON COLUMN cms.acordeon_item."titulo" IS 'ITA filas 13 | Res.1519/2020 Anexo 1 CC13 (lenguaje claro)';
        COMMENT ON COLUMN cms.acordeon_item."contenido_html" IS 'Columna contenido_html de cms.acordeon_item.';
        COMMENT ON COLUMN cms.acordeon_item."orden" IS 'Columna orden de cms.acordeon_item.';
        COMMENT ON COLUMN cms.acordeon_item."abierto_por_defecto" IS 'Columna abierto_por_defecto de cms.acordeon_item.';
        COMMENT ON COLUMN cms.acordeon_item."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.acordeon_item."created_at" IS 'Fecha de creación del registro de enlace.';
        COMMENT ON TABLE cms.bloque_aviso IS 'Subtipo aviso o alerta con vigencia. | Fuente: Res.1519/2020 Anexo 1 CC15; matriz fila 10';
        COMMENT ON COLUMN cms.bloque_aviso."bloque_id" IS 'Columna bloque_id de cms.bloque_aviso.';
        COMMENT ON COLUMN cms.bloque_aviso."tipo_aviso_id" IS 'Columna tipo_aviso_id de cms.bloque_aviso.';
        COMMENT ON COLUMN cms.bloque_aviso."mensaje" IS 'ITA filas 10 | Res.1519/2020 Anexo 1 CC15 (advertencias bien ubicadas)';
        COMMENT ON COLUMN cms.bloque_aviso."vigente_desde" IS 'Columna vigente_desde de cms.bloque_aviso.';
        COMMENT ON COLUMN cms.bloque_aviso."vigente_hasta" IS 'Columna vigente_hasta de cms.bloque_aviso.';
        COMMENT ON COLUMN cms.bloque_aviso."url_destino" IS 'Columna url_destino de cms.bloque_aviso.';
        COMMENT ON COLUMN cms.bloque_aviso."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.bloque_documento IS 'Subtipo documento descargable con metadatos de accesibilidad. | Fuente: Res.1519/2020 Anexo 1 CC1, CC14; matriz filas 13, 14';
        COMMENT ON COLUMN cms.bloque_documento."bloque_id" IS 'Columna bloque_id de cms.bloque_documento.';
        COMMENT ON COLUMN cms.bloque_documento."documento_id" IS 'Columna documento_id de cms.bloque_documento.';
        COMMENT ON COLUMN cms.bloque_documento."etiqueta" IS 'ITA filas 13';
        COMMENT ON COLUMN cms.bloque_documento."formato" IS 'ITA filas 14 | Res.1519/2020 Anexo 1 CC1-CC32 (documentos accesibles)';
        COMMENT ON COLUMN cms.bloque_documento."peso_bytes" IS 'Columna peso_bytes de cms.bloque_documento.';
        COMMENT ON COLUMN cms.bloque_documento."idioma_id" IS 'Columna idioma_id de cms.bloque_documento.';
        COMMENT ON COLUMN cms.bloque_documento."es_accesible" IS 'Anexo 1 capítulo 3: los documentos publicados deben ser accesibles | ITA filas 14';
        COMMENT ON COLUMN cms.bloque_documento."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.bloque_enlace IS 'Subtipo enlace o botón de acción. | Fuente: Res.1519/2020 Anexo 1 CC7, CC13; matriz filas 9, 13';
        COMMENT ON COLUMN cms.bloque_enlace."bloque_id" IS 'Columna bloque_id de cms.bloque_enlace.';
        COMMENT ON COLUMN cms.bloque_enlace."tipo_enlace_id" IS 'Columna tipo_enlace_id de cms.bloque_enlace.';
        COMMENT ON COLUMN cms.bloque_enlace."pagina_destino_id" IS 'Columna pagina_destino_id de cms.bloque_enlace.';
        COMMENT ON COLUMN cms.bloque_enlace."etiqueta" IS 'ITA filas 9,13 | Res.1519/2020 Anexo 1 CC7, CC13';
        COMMENT ON COLUMN cms.bloque_enlace."url" IS 'Columna url de cms.bloque_enlace.';
        COMMENT ON COLUMN cms.bloque_enlace."target" IS 'Columna target de cms.bloque_enlace.';
        COMMENT ON COLUMN cms.bloque_enlace."rel" IS 'Columna rel de cms.bloque_enlace.';
        COMMENT ON COLUMN cms.bloque_enlace."descripcion" IS 'Columna descripcion de cms.bloque_enlace.';
        COMMENT ON COLUMN cms.bloque_enlace."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.bloque_formulario IS 'Subtipo bloque que inserta un formulario en la página. | Fuente: Res.1519/2020 Anexo 1 CC15; matriz fila 10';
        COMMENT ON COLUMN cms.bloque_formulario."bloque_id" IS 'Columna bloque_id de cms.bloque_formulario.';
        COMMENT ON COLUMN cms.bloque_formulario."formulario_id" IS 'Columna formulario_id de cms.bloque_formulario.';
        COMMENT ON COLUMN cms.bloque_formulario."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.bloque_galeria IS 'Subtipo galería de imágenes. | Fuente: Res.1519/2020 Anexo 1 CC1, CC6; matriz fila 6';
        COMMENT ON COLUMN cms.bloque_galeria."bloque_id" IS 'Columna bloque_id de cms.bloque_galeria.';
        COMMENT ON COLUMN cms.bloque_galeria."titulo" IS 'Columna titulo de cms.bloque_galeria.';
        COMMENT ON COLUMN cms.bloque_galeria."columnas" IS 'Columna columnas de cms.bloque_galeria.';
        COMMENT ON COLUMN cms.bloque_galeria."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.bloque_lista IS 'Subtipo listado dinámico de contenidos publicados. | Fuente: Anexo 2 §2.4.5; matriz fila 274';
        COMMENT ON COLUMN cms.bloque_lista."bloque_id" IS 'Columna bloque_id de cms.bloque_lista.';
        COMMENT ON COLUMN cms.bloque_lista."titulo" IS 'Columna titulo de cms.bloque_lista.';
        COMMENT ON COLUMN cms.bloque_lista."tipo_pagina_filtro_id" IS 'Columna tipo_pagina_filtro_id de cms.bloque_lista.';
        COMMENT ON COLUMN cms.bloque_lista."categoria_noticia_id" IS 'Columna categoria_noticia_id de cms.bloque_lista.';
        COMMENT ON COLUMN cms.bloque_lista."limite" IS 'Columna limite de cms.bloque_lista.';
        COMMENT ON COLUMN cms.bloque_lista."orden" IS 'Columna orden de cms.bloque_lista.';
        COMMENT ON COLUMN cms.bloque_lista."pagina_ver_mas_id" IS 'Columna pagina_ver_mas_id de cms.bloque_lista.';
        COMMENT ON COLUMN cms.bloque_lista."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.bloque_medio IS 'Subtipo imagen con texto alternativo obligatorio. | Fuente: Res.1519/2020 Anexo 1 CC1, CC6, CC19; matriz filas 6, 12';
        COMMENT ON COLUMN cms.bloque_medio."bloque_id" IS 'Columna bloque_id de cms.bloque_medio.';
        COMMENT ON COLUMN cms.bloque_medio."medio_id" IS 'Columna medio_id de cms.bloque_medio.';
        COMMENT ON COLUMN cms.bloque_medio."alt" IS 'ITA filas 6 | Res.1519/2020 Anexo 1 CC1 (alternativa textual)';
        COMMENT ON COLUMN cms.bloque_medio."pie" IS 'Columna pie de cms.bloque_medio.';
        COMMENT ON COLUMN cms.bloque_medio."es_decorativo" IS 'Si es decorativo, alt debe ser cadena vacía y es_decorativo=true (CC1) | ITA filas 6';
        COMMENT ON COLUMN cms.bloque_medio."enlace_url" IS 'Columna enlace_url de cms.bloque_medio.';
        COMMENT ON COLUMN cms.bloque_medio."permite_control_reproduccion" IS 'ITA filas 12 | Res.1519/2020 Anexo 1 CC19-CC20 (control de movimiento y contenido temporizado)';
        COMMENT ON COLUMN cms.bloque_medio."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.bloque_texto IS 'Subtipo texto enriquecido de un bloque. | Fuente: Res.1519/2020 Anexo 1 CC9, CC11; matriz filas 9, 13';
        COMMENT ON COLUMN cms.bloque_texto."bloque_id" IS 'Columna bloque_id de cms.bloque_texto.';
        COMMENT ON COLUMN cms.bloque_texto."html" IS 'ITA filas 9,13 | Res.1519/2020 Anexo 1 CC9, CC11 (marcado semántico bien utilizado)';
        COMMENT ON COLUMN cms.bloque_texto."texto_plano" IS 'Copia en texto plano para buscador y lectores de pantalla';
        COMMENT ON COLUMN cms.bloque_texto."nivel_encabezado" IS 'ITA filas 9 | Res.1519/2020 Anexo 1 CC8 (jerarquía de encabezados)';
        COMMENT ON COLUMN cms.bloque_texto."idioma_contenido_id" IS 'NULL = idioma de la versión';
        COMMENT ON COLUMN cms.bloque_texto."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.bloque_video IS 'Subtipo video con subtítulos, audiodescripción, guion y lengua de señas. | Fuente: Res.1519/2020 Anexo 1 CC2-CC3, CC19-CC20; matriz filas 7, 12';
        COMMENT ON COLUMN cms.bloque_video."bloque_id" IS 'Columna bloque_id de cms.bloque_video.';
        COMMENT ON COLUMN cms.bloque_video."medio_id" IS 'Columna medio_id de cms.bloque_video.';
        COMMENT ON COLUMN cms.bloque_video."url_externa" IS 'Si el video no está en la mediateca propia';
        COMMENT ON COLUMN cms.bloque_video."proveedor" IS 'Columna proveedor de cms.bloque_video.';
        COMMENT ON COLUMN cms.bloque_video."tiene_subtitulos" IS 'ITA filas 7 | Res.1519/2020 Anexo 1 CC2';
        COMMENT ON COLUMN cms.bloque_video."subtitulos_url" IS 'ITA filas 7';
        COMMENT ON COLUMN cms.bloque_video."tiene_audiodescripcion" IS 'ITA filas 7 | Res.1519/2020 Anexo 1 CC3';
        COMMENT ON COLUMN cms.bloque_video."audiodescripcion_url" IS 'ITA filas 7';
        COMMENT ON COLUMN cms.bloque_video."guion_texto" IS 'ITA filas 7 | Matriz fila 7 (guion en texto)';
        COMMENT ON COLUMN cms.bloque_video."lengua_senas_url" IS 'ITA filas 7 | Matriz fila 7 (lengua de señas)';
        COMMENT ON COLUMN cms.bloque_video."autoplay" IS 'CC19/CC20: no se permite reproducción automática sin control | ITA filas 12';
        COMMENT ON COLUMN cms.bloque_video."duracion_seg" IS 'Columna duracion_seg de cms.bloque_video.';
        COMMENT ON COLUMN cms.bloque_video."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.galeria_item IS 'Elemento de una galería con su texto alternativo. | Fuente: Res.1519/2020 Anexo 1 CC1 (alternativa textual de cada imagen); matriz fila 6';
        COMMENT ON COLUMN cms.galeria_item."galeria_bloque_id" IS 'Columna galeria_bloque_id de cms.galeria_item.';
        COMMENT ON COLUMN cms.galeria_item."medio_id" IS 'Columna medio_id de cms.galeria_item.';
        COMMENT ON COLUMN cms.galeria_item."alt" IS 'ITA filas 6 | Res.1519/2020 Anexo 1 CC1';
        COMMENT ON COLUMN cms.galeria_item."pie" IS 'Columna pie de cms.galeria_item.';
        COMMENT ON COLUMN cms.galeria_item."orden" IS 'Columna orden de cms.galeria_item.';
        COMMENT ON COLUMN cms.galeria_item."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.galeria_item."created_at" IS 'Fecha de creación del registro de enlace.';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP TABLE IF EXISTS cms.bloque_formulario CASCADE;
        DROP TABLE IF EXISTS cms.bloque_documento CASCADE;
        DROP TABLE IF EXISTS cms.bloque_aviso CASCADE;
        DROP TABLE IF EXISTS cms.bloque_lista CASCADE;
        DROP TABLE IF EXISTS cms.acordeon_item CASCADE;
        DROP TABLE IF EXISTS cms.bloque_acordeon CASCADE;
        DROP TABLE IF EXISTS cms.bloque_enlace CASCADE;
        DROP TABLE IF EXISTS cms.galeria_item CASCADE;
        DROP TABLE IF EXISTS cms.bloque_galeria CASCADE;
        DROP TABLE IF EXISTS cms.bloque_video CASCADE;
        DROP TABLE IF EXISTS cms.bloque_medio CASCADE;
        DROP TABLE IF EXISTS cms.bloque_texto CASCADE;
        DROP TABLE IF EXISTS cms.bloque CASCADE;
        DROP FUNCTION IF EXISTS cms.validar_subtipo_bloque() CASCADE;
        DROP FUNCTION IF EXISTS cms.bloquear_bloque_publicado() CASCADE;
        SQL);
    }
};
