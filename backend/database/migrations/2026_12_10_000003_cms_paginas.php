<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.1 · CMS editorial — Tema, plantillas, páginas, versiones y rutas.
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
        CREATE OR REPLACE FUNCTION cms.validar_ruta_sitio() RETURNS trigger LANGUAGE plpgsql AS $$
        DECLARE
            v_sitio bigint;
        BEGIN
            SELECT p.sitio_id INTO v_sitio FROM cms.pagina p WHERE p.id = NEW.pagina_id;
            IF v_sitio IS DISTINCT FROM NEW.sitio_id THEN
                RAISE EXCEPTION 'La ruta debe pertenecer al mismo sitio de su pagina (sitio % vs %)', NEW.sitio_id, v_sitio
                    USING ERRCODE = 'check_violation';
            END IF;
            RETURN NEW;
        END $$;

        CREATE OR REPLACE FUNCTION cms.validar_version_editorial() RETURNS trigger LANGUAGE plpgsql AS $$
        DECLARE
            v_origen integer;
            v_destino integer;
            v_publicado integer;
            v_codigo text;
        BEGIN
            SELECT id INTO v_destino FROM cms.estado_contenido WHERE codigo = 'publicado';
            SELECT ec.codigo INTO v_codigo FROM cms.estado_contenido ec WHERE ec.id = NEW.estado_id;

            -- Una sola versión publicada por página e idioma.
            NEW.es_publicada := (v_codigo = 'publicado');
            IF NEW.es_publicada THEN
                SELECT count(*) INTO v_publicado FROM cms.pagina_version
                 WHERE pagina_id = NEW.pagina_id AND idioma_id = NEW.idioma_id
                   AND es_publicada AND id <> COALESCE(NEW.id, -1);
                IF v_publicado > 0 THEN
                    RAISE EXCEPTION 'La página % ya tiene una versión publicada en el idioma % (una sola fuente de verdad)', NEW.pagina_id, NEW.idioma_id
                        USING ERRCODE = 'unique_violation';
                END IF;
                IF NEW.publicada_en IS NULL THEN
                    NEW.publicada_en := now();
                END IF;
            END IF;

            -- Toda transición de estado debe estar autorizada en cms.transicion_estado.
            IF TG_OP = 'UPDATE' AND NEW.estado_id <> OLD.estado_id THEN
                v_origen := OLD.estado_id;
                IF NOT EXISTS (SELECT 1 FROM cms.transicion_estado t
                                WHERE t.estado_origen_id = v_origen AND t.estado_destino_id = NEW.estado_id) THEN
                    RAISE EXCEPTION 'Transición editorial no permitida: % -> %', v_origen, NEW.estado_id
                        USING ERRCODE = 'check_violation';
                END IF;
                IF (SELECT requiere_motivo FROM cms.transicion_estado t
                     WHERE t.estado_origen_id = v_origen AND t.estado_destino_id = NEW.estado_id LIMIT 1)
                   AND (NEW.motivo_cambio IS NULL OR btrim(NEW.motivo_cambio) = '') THEN
                    RAISE EXCEPTION 'La transición a % exige motivo de cambio', v_codigo
                        USING ERRCODE = 'check_violation';
                END IF;
            END IF;
            RETURN NEW;
        END $$;

        CREATE OR REPLACE FUNCTION cms.validar_arbol_pagina() RETURNS trigger LANGUAGE plpgsql AS $$
        DECLARE
            actual bigint := NEW.pagina_padre_id;
            nivel integer := 1;
        BEGIN
            WHILE actual IS NOT NULL LOOP
                IF actual = NEW.id THEN
                    RAISE EXCEPTION 'El árbol de páginas tendría un ciclo (5FN: sin ciclos) en la página %', NEW.id
                        USING ERRCODE = 'check_violation';
                END IF;
                nivel := nivel + 1;
                IF nivel > 8 THEN
                    RAISE EXCEPTION 'El árbol de páginas supera 8 niveles (página %)', NEW.id USING ERRCODE = 'check_violation';
                END IF;
                SELECT pagina_padre_id INTO actual FROM cms.pagina WHERE id = actual;
            END LOOP;
            RETURN NEW;
        END $$;

        -- Tablas
        CREATE TABLE cms.tema (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "sitio_id" bigint NOT NULL REFERENCES cms.sitio(id) ON DELETE CASCADE,
            "nombre" varchar(120) NOT NULL,
            "version" smallint NOT NULL DEFAULT 1,
            "color_primario" varchar(7) NOT NULL CHECK (color_primario ~ '^#[0-9A-Fa-f]{6}$'),
            "color_secundario" varchar(7) NOT NULL CHECK (color_secundario ~ '^#[0-9A-Fa-f]{6}$'),
            "color_acento" varchar(7) NOT NULL CHECK (color_acento ~ '^#[0-9A-Fa-f]{6}$'),
            "color_texto" varchar(7) NOT NULL DEFAULT '#111111' CHECK (color_texto ~ '^#[0-9A-Fa-f]{6}$'),
            "color_fondo" varchar(7) NOT NULL DEFAULT '#FFFFFF' CHECK (color_fondo ~ '^#[0-9A-Fa-f]{6}$'),
            "tipografia_titulos" varchar(120) NOT NULL,
            "tipografia_cuerpo" varchar(120) NOT NULL,
            "tamano_base_px" smallint NOT NULL DEFAULT 16 CHECK (tamano_base_px between 12 and 24),
            "permite_ampliacion_200" boolean NOT NULL DEFAULT true,
            "logo_entidad_id" bigint REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "logo_govco_id" bigint REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "logo_marca_pais_id" bigint REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "favicon_id" bigint REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "css_adicional" text,
            "vigente_desde" date,
            "vigente_hasta" date,
            "es_activo" boolean NOT NULL DEFAULT true,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("sitio_id", "nombre", "version"),
            CONSTRAINT ck_tema_vigencia CHECK (vigente_hasta IS NULL OR vigente_desde IS NULL OR vigente_hasta >= vigente_desde)
        );

        CREATE TABLE cms.plantilla (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "sitio_id" bigint NOT NULL REFERENCES cms.sitio(id) ON DELETE CASCADE,
            "tipo_pagina_id" bigint NOT NULL REFERENCES cms.tipo_pagina(id) ON DELETE RESTRICT,
            "nombre" varchar(120) NOT NULL,
            "clave" varchar(80) NOT NULL,
            "descripcion" text,
            "es_activa" boolean NOT NULL DEFAULT true,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("sitio_id", "clave")
        );

        CREATE TABLE cms.plantilla_region (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "plantilla_id" bigint NOT NULL REFERENCES cms.plantilla(id) ON DELETE CASCADE,
            "region_id" bigint NOT NULL REFERENCES cms.region(id) ON DELETE RESTRICT,
            "clave" varchar(60) NOT NULL,
            "orden" smallint NOT NULL DEFAULT 0,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("plantilla_id", "clave")
        );

        CREATE TABLE cms.pagina (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "sitio_id" bigint NOT NULL REFERENCES cms.sitio(id) ON DELETE CASCADE,
            "tipo_pagina_id" bigint NOT NULL REFERENCES cms.tipo_pagina(id) ON DELETE RESTRICT,
            "pagina_padre_id" bigint REFERENCES cms.pagina(id) ON DELETE RESTRICT,
            "plantilla_id" bigint REFERENCES cms.plantilla(id) ON DELETE RESTRICT,
            "clave" varchar(120) NOT NULL,
            "es_inicio" boolean NOT NULL DEFAULT false,
            "orden" smallint NOT NULL DEFAULT 0,
            "requiere_autenticacion" boolean NOT NULL DEFAULT false,
            "visible_mapa_sitio" boolean NOT NULL DEFAULT true,
            "activa" boolean NOT NULL DEFAULT true,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("sitio_id", "clave"),
            CONSTRAINT ck_pagina_raiz_no_padre CHECK (pagina_padre_id IS NULL OR pagina_padre_id <> id)
        );

        CREATE TABLE cms.pagina_version (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "pagina_id" bigint NOT NULL REFERENCES cms.pagina(id) ON DELETE CASCADE,
            "idioma_id" bigint NOT NULL REFERENCES cms.idioma(id) ON DELETE RESTRICT,
            "estado_id" bigint NOT NULL REFERENCES cms.estado_contenido(id) ON DELETE RESTRICT,
            "numero_version" integer NOT NULL CHECK (numero_version > 0),
            "titulo" varchar(250) NOT NULL,
            "resumen" varchar(500),
            "seo_titulo" varchar(200),
            "seo_descripcion" varchar(320),
            "seo_canonical" varchar(500),
            "seo_imagen_id" bigint REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "seo_robots" varchar(50) NOT NULL DEFAULT 'index,follow' CHECK (seo_robots in ('index,follow','noindex,follow','index,nofollow','noindex,nofollow')),
            "autor_id" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "revisor_id" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "aprobador_id" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "motivo_cambio" text,
            "programada_para" timestamptz,
            "publicada_en" timestamptz,
            "es_publicada" boolean NOT NULL DEFAULT false,
            "fecha_publicacion" timestamptz,
            "retirado_en" timestamptz,
            "motivo_retiro" text,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("pagina_id", "idioma_id", "numero_version"),
            CONSTRAINT ck_version_publicada_fecha CHECK (es_publicada = false OR publicada_en IS NOT NULL OR fecha_publicacion IS NOT NULL)
        );

        CREATE TABLE cms.pagina_ruta (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "pagina_id" bigint NOT NULL REFERENCES cms.pagina(id) ON DELETE CASCADE,
            "sitio_id" bigint NOT NULL REFERENCES cms.sitio(id) ON DELETE CASCADE,
            "idioma_id" bigint NOT NULL REFERENCES cms.idioma(id) ON DELETE RESTRICT,
            "slug" varchar(200) NOT NULL CHECK (slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$'),
            "es_canonica" boolean NOT NULL DEFAULT false,
            "es_actual" boolean NOT NULL DEFAULT true,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("sitio_id", "idioma_id", "slug")
        );

        -- Índices
        CREATE INDEX IF NOT EXISTS ix_cms_plantilla_sitio_id ON cms.plantilla ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_plantilla_tipo_pagina_id ON cms.plantilla ("tipo_pagina_id");
        CREATE INDEX IF NOT EXISTS ix_cms_plantilla_created_by ON cms.plantilla ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_plantilla_updated_by ON cms.plantilla ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_sitio_id ON cms.pagina ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_tipo_pagina_id ON cms.pagina ("tipo_pagina_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_pagina_padre_id ON cms.pagina ("pagina_padre_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_plantilla_id ON cms.pagina ("plantilla_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_created_by ON cms.pagina ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_updated_by ON cms.pagina ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_ruta_pagina_id ON cms.pagina_ruta ("pagina_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_ruta_sitio_id ON cms.pagina_ruta ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_ruta_idioma_id ON cms.pagina_ruta ("idioma_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_ruta_created_by ON cms.pagina_ruta ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_ruta_updated_by ON cms.pagina_ruta ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_version_pagina_id ON cms.pagina_version ("pagina_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_version_idioma_id ON cms.pagina_version ("idioma_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_version_estado_id ON cms.pagina_version ("estado_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_version_seo_imagen_id ON cms.pagina_version ("seo_imagen_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_version_autor_id ON cms.pagina_version ("autor_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_version_revisor_id ON cms.pagina_version ("revisor_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_version_aprobador_id ON cms.pagina_version ("aprobador_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_version_created_by ON cms.pagina_version ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_pagina_version_updated_by ON cms.pagina_version ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_plantilla_region_plantilla_id ON cms.plantilla_region ("plantilla_id");
        CREATE INDEX IF NOT EXISTS ix_cms_plantilla_region_region_id ON cms.plantilla_region ("region_id");
        CREATE INDEX IF NOT EXISTS ix_cms_tema_sitio_id ON cms.tema ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_tema_logo_entidad_id ON cms.tema ("logo_entidad_id");
        CREATE INDEX IF NOT EXISTS ix_cms_tema_logo_govco_id ON cms.tema ("logo_govco_id");
        CREATE INDEX IF NOT EXISTS ix_cms_tema_logo_marca_pais_id ON cms.tema ("logo_marca_pais_id");
        CREATE INDEX IF NOT EXISTS ix_cms_tema_favicon_id ON cms.tema ("favicon_id");
        CREATE INDEX IF NOT EXISTS ix_cms_tema_created_by ON cms.tema ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_tema_updated_by ON cms.tema ("updated_by");
        CREATE UNIQUE INDEX uq_pagina_inicio ON cms.pagina (sitio_id) WHERE es_inicio;
        CREATE UNIQUE INDEX uq_version_publicada ON cms.pagina_version (pagina_id, idioma_id) WHERE es_publicada;
        CREATE UNIQUE INDEX uq_ruta_canonica ON cms.pagina_ruta (pagina_id, idioma_id) WHERE es_canonica;

        -- Disparadores
        CREATE TRIGGER trg_plantilla_upd BEFORE UPDATE ON cms.plantilla FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_pagina_upd BEFORE UPDATE ON cms.pagina FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_pagina_ruta_upd BEFORE UPDATE ON cms.pagina_ruta FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_pagina_version_upd BEFORE UPDATE ON cms.pagina_version FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_pagina_version_nodel BEFORE DELETE ON cms.pagina_version FOR EACH ROW EXECUTE FUNCTION public.bloquear_borrado_publicado();
        CREATE TRIGGER trg_tema_upd BEFORE UPDATE ON cms.tema FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_ruta_sitio BEFORE INSERT OR UPDATE ON cms.pagina_ruta FOR EACH ROW EXECUTE FUNCTION cms.validar_ruta_sitio();
        CREATE TRIGGER trg_version_editorial BEFORE INSERT OR UPDATE ON cms.pagina_version FOR EACH ROW EXECUTE FUNCTION cms.validar_version_editorial();
        CREATE TRIGGER trg_pagina_audit AFTER INSERT OR UPDATE OR DELETE ON cms.pagina FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();
        CREATE TRIGGER trg_pagina_version_audit AFTER INSERT OR UPDATE OR DELETE ON cms.pagina_version FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();
        CREATE TRIGGER trg_tema_audit AFTER INSERT OR UPDATE OR DELETE ON cms.tema FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();
        CREATE TRIGGER trg_pagina_arbol BEFORE INSERT OR UPDATE OF pagina_padre_id ON cms.pagina FOR EACH ROW EXECUTE FUNCTION cms.validar_arbol_pagina();

        -- Comentarios de trazabilidad
        COMMENT ON TABLE cms.plantilla IS 'Plantilla de página que define las regiones disponibles. | Fuente: Res.1519/2020 Anexo 1 CC8, CC9; matriz fila 9';
        COMMENT ON COLUMN cms.plantilla."sitio_id" IS 'Columna sitio_id de cms.plantilla.';
        COMMENT ON COLUMN cms.plantilla."tipo_pagina_id" IS 'Columna tipo_pagina_id de cms.plantilla.';
        COMMENT ON COLUMN cms.plantilla."nombre" IS 'Columna nombre de cms.plantilla.';
        COMMENT ON COLUMN cms.plantilla."clave" IS 'Columna clave de cms.plantilla.';
        COMMENT ON COLUMN cms.plantilla."descripcion" IS 'Columna descripcion de cms.plantilla.';
        COMMENT ON COLUMN cms.plantilla."es_activa" IS 'Columna es_activa de cms.plantilla.';
        COMMENT ON COLUMN cms.plantilla."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.plantilla."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.plantilla."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.plantilla."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.plantilla."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.plantilla."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.pagina IS 'Página del árbol del sitio (nodo estable, independiente de su versión). | Fuente: Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4; matriz filas 11, 28, 274';
        COMMENT ON COLUMN cms.pagina."sitio_id" IS 'Columna sitio_id de cms.pagina.';
        COMMENT ON COLUMN cms.pagina."tipo_pagina_id" IS 'Columna tipo_pagina_id de cms.pagina.';
        COMMENT ON COLUMN cms.pagina."pagina_padre_id" IS 'Árbol del sitio: NULL para la portada';
        COMMENT ON COLUMN cms.pagina."plantilla_id" IS 'Columna plantilla_id de cms.pagina.';
        COMMENT ON COLUMN cms.pagina."clave" IS 'Identificador estable usado por el enrutador de Laravel';
        COMMENT ON COLUMN cms.pagina."es_inicio" IS 'ITA filas 274';
        COMMENT ON COLUMN cms.pagina."orden" IS 'ITA filas 11 | Res.1519/2020 Anexo 1 CC11, CC14';
        COMMENT ON COLUMN cms.pagina."requiere_autenticacion" IS 'Columna requiere_autenticacion de cms.pagina.';
        COMMENT ON COLUMN cms.pagina."visible_mapa_sitio" IS 'ITA filas 28 | Anexo 2 §2.2.1 num. 4 (mapa del sitio)';
        COMMENT ON COLUMN cms.pagina."activa" IS 'Columna activa de cms.pagina.';
        COMMENT ON COLUMN cms.pagina."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.pagina."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.pagina."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.pagina."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.pagina."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.pagina."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.pagina_ruta IS 'Ruta (slug) canónica o alternativa de una página por idioma. | Fuente: Res.1519/2020 Anexo 2 §2.4.1; Res.1519/2020 Anexo 1 CC12 (múltiples vías de acceso)';
        COMMENT ON COLUMN cms.pagina_ruta."pagina_id" IS 'Columna pagina_id de cms.pagina_ruta.';
        COMMENT ON COLUMN cms.pagina_ruta."sitio_id" IS 'Sitio al que pertenece la ruta: hace única la dirección dentro del sitio (permite /dependencias/{slug} sin colisión)';
        COMMENT ON COLUMN cms.pagina_ruta."idioma_id" IS 'Columna idioma_id de cms.pagina_ruta.';
        COMMENT ON COLUMN cms.pagina_ruta."slug" IS 'Ruta amigable en minúsculas; una sola canónica por página e idioma';
        COMMENT ON COLUMN cms.pagina_ruta."es_canonica" IS 'Columna es_canonica de cms.pagina_ruta.';
        COMMENT ON COLUMN cms.pagina_ruta."es_actual" IS 'Columna es_actual de cms.pagina_ruta.';
        COMMENT ON COLUMN cms.pagina_ruta."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.pagina_ruta."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.pagina_ruta."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.pagina_ruta."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.pagina_ruta."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.pagina_ruta."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.pagina_version IS 'Versión editorial de una página en un idioma (una fila por versión). | Fuente: Res.1519/2020 art. 5; Res.1519/2020 Anexo 1 CC1-CC32; matriz filas 6-14, 13, 274';
        COMMENT ON COLUMN cms.pagina_version."pagina_id" IS 'Columna pagina_id de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."idioma_id" IS 'Columna idioma_id de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."estado_id" IS 'Columna estado_id de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."numero_version" IS 'Columna numero_version de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."titulo" IS 'ITA filas 13,274 | Ley 1712/2014 art. 9 lit. a) (lenguaje claro)';
        COMMENT ON COLUMN cms.pagina_version."resumen" IS 'Columna resumen de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."seo_titulo" IS 'Columna seo_titulo de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."seo_descripcion" IS 'Columna seo_descripcion de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."seo_canonical" IS 'Columna seo_canonical de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."seo_imagen_id" IS 'Columna seo_imagen_id de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."seo_robots" IS 'Columna seo_robots de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."autor_id" IS 'Columna autor_id de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."revisor_id" IS 'Columna revisor_id de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."aprobador_id" IS 'Columna aprobador_id de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."motivo_cambio" IS 'Columna motivo_cambio de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."programada_para" IS 'Columna programada_para de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."publicada_en" IS 'Columna publicada_en de cms.pagina_version.';
        COMMENT ON COLUMN cms.pagina_version."es_publicada" IS 'Derivado por disparador desde estado_id; habilita el índice único parcial (una publicada por página e idioma)';
        COMMENT ON COLUMN cms.pagina_version."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.pagina_version."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.pagina_version."fecha_publicacion" IS 'Fecha de publicación (NULL = no visible al público).';
        COMMENT ON COLUMN cms.pagina_version."retirado_en" IS 'Fecha de retiro lógico; lo publicado no se elimina.';
        COMMENT ON COLUMN cms.pagina_version."motivo_retiro" IS 'Motivo del retiro lógico (Res. 1519/2020 art. 5).';
        COMMENT ON COLUMN cms.pagina_version."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.pagina_version."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.pagina_version."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.pagina_version."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.plantilla_region IS 'Región de una plantilla, con su orden de lectura. | Fuente: Res.1519/2020 Anexo 1 CC8, CC14; matriz filas 9, 11';
        COMMENT ON COLUMN cms.plantilla_region."plantilla_id" IS 'Columna plantilla_id de cms.plantilla_region.';
        COMMENT ON COLUMN cms.plantilla_region."region_id" IS 'Columna region_id de cms.plantilla_region.';
        COMMENT ON COLUMN cms.plantilla_region."clave" IS 'Columna clave de cms.plantilla_region.';
        COMMENT ON COLUMN cms.plantilla_region."orden" IS 'ITA filas 9 | Res.1519/2020 Anexo 1 CC8, CC14';
        COMMENT ON COLUMN cms.plantilla_region."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.plantilla_region."created_at" IS 'Fecha de creación del registro de enlace.';
        COMMENT ON TABLE cms.tema IS 'Tema visual del sitio (colores, tipografías, logos) administrable desde el panel. | Fuente: Res.1519/2020 Anexo 1 CC4, CC5; Res.1519/2020 Anexo 2 §2.1-2.2; matriz filas 8, 19';
        COMMENT ON COLUMN cms.tema."sitio_id" IS 'Columna sitio_id de cms.tema.';
        COMMENT ON COLUMN cms.tema."nombre" IS 'Columna nombre de cms.tema.';
        COMMENT ON COLUMN cms.tema."version" IS 'Columna version de cms.tema.';
        COMMENT ON COLUMN cms.tema."color_primario" IS 'ITA filas 8';
        COMMENT ON COLUMN cms.tema."color_secundario" IS 'Columna color_secundario de cms.tema.';
        COMMENT ON COLUMN cms.tema."color_acento" IS 'Columna color_acento de cms.tema.';
        COMMENT ON COLUMN cms.tema."color_texto" IS 'ITA filas 8 | Res.1519/2020 Anexo 1 CC5 (contraste)';
        COMMENT ON COLUMN cms.tema."color_fondo" IS 'ITA filas 8';
        COMMENT ON COLUMN cms.tema."tipografia_titulos" IS 'Columna tipografia_titulos de cms.tema.';
        COMMENT ON COLUMN cms.tema."tipografia_cuerpo" IS 'Columna tipografia_cuerpo de cms.tema.';
        COMMENT ON COLUMN cms.tema."tamano_base_px" IS 'ITA filas 8 | Res.1519/2020 Anexo 1 CC4 (texto mínimo 12 puntos y ampliable al 200 %)';
        COMMENT ON COLUMN cms.tema."permite_ampliacion_200" IS 'ITA filas 8';
        COMMENT ON COLUMN cms.tema."logo_entidad_id" IS 'Columna logo_entidad_id de cms.tema.';
        COMMENT ON COLUMN cms.tema."logo_govco_id" IS 'ITA filas 19 | Anexo 2 §2.1.1';
        COMMENT ON COLUMN cms.tema."logo_marca_pais_id" IS 'ITA filas 19 | Anexo 2 §2.2.1 num. 1';
        COMMENT ON COLUMN cms.tema."favicon_id" IS 'Columna favicon_id de cms.tema.';
        COMMENT ON COLUMN cms.tema."css_adicional" IS 'Columna css_adicional de cms.tema.';
        COMMENT ON COLUMN cms.tema."vigente_desde" IS 'Columna vigente_desde de cms.tema.';
        COMMENT ON COLUMN cms.tema."vigente_hasta" IS 'Columna vigente_hasta de cms.tema.';
        COMMENT ON COLUMN cms.tema."es_activo" IS 'Columna es_activo de cms.tema.';
        COMMENT ON COLUMN cms.tema."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.tema."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.tema."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.tema."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.tema."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.tema."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP TABLE IF EXISTS cms.pagina_ruta CASCADE;
        DROP TABLE IF EXISTS cms.pagina_version CASCADE;
        DROP TABLE IF EXISTS cms.pagina CASCADE;
        DROP TABLE IF EXISTS cms.plantilla_region CASCADE;
        DROP TABLE IF EXISTS cms.plantilla CASCADE;
        DROP TABLE IF EXISTS cms.tema CASCADE;
        DROP FUNCTION IF EXISTS cms.validar_ruta_sitio() CASCADE;
        DROP FUNCTION IF EXISTS cms.validar_version_editorial() CASCADE;
        DROP FUNCTION IF EXISTS cms.validar_arbol_pagina() CASCADE;
        SQL);
    }
};
