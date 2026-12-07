<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.1 · CMS editorial — Sitio y mediateca: medios y variantes responsivas.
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
        CREATE OR REPLACE FUNCTION cms.validar_sitio() RETURNS trigger LANGUAGE plpgsql AS $$
        DECLARE
            v_tipo text;
        BEGIN
            SELECT ts.codigo INTO v_tipo FROM cms.tipo_sitio ts WHERE ts.id = NEW.tipo_sitio_id;
            IF v_tipo = 'micrositio' THEN
                IF NEW.dependencia_id IS NULL OR NEW.slug IS NULL OR NEW.sitio_padre_id IS NULL THEN
                    RAISE EXCEPTION 'Un micrositio exige dependencia, slug y sitio padre (Decreto 2106/2019 art. 14)'
                        USING ERRCODE = 'check_violation';
                END IF;
            ELSIF v_tipo = 'principal' THEN
                IF NEW.dependencia_id IS NOT NULL OR NEW.slug IS NOT NULL OR NEW.sitio_padre_id IS NOT NULL THEN
                    RAISE EXCEPTION 'El sitio principal no admite dependencia, slug ni sitio padre'
                        USING ERRCODE = 'check_violation';
                END IF;
            END IF;
            RETURN NEW;
        END $$;

        CREATE OR REPLACE FUNCTION cms.registrar_cambio() RETURNS trigger LANGUAGE plpgsql AS $$
        DECLARE
            v_usuario bigint;
        BEGIN
            BEGIN
                v_usuario := NULLIF(current_setting('app.user_id', true), '')::bigint;
            EXCEPTION WHEN others THEN
                v_usuario := NULL;
            END;
            INSERT INTO cms.auditoria_cambio
                (tabla_afectada, registro_id, operacion, datos_antes, datos_despues, usuario_id, ip, user_agent)
            VALUES
                (TG_TABLE_NAME,
                 COALESCE((to_jsonb(NEW) ->> 'id')::bigint, (to_jsonb(OLD) ->> 'id')::bigint),
                 TG_OP,
                 CASE WHEN TG_OP IN ('UPDATE','DELETE') THEN to_jsonb(OLD) END,
                 CASE WHEN TG_OP IN ('INSERT','UPDATE') THEN to_jsonb(NEW) END,
                 v_usuario,
                 NULLIF(current_setting('app.ip', true), '')::inet,
                 NULLIF(current_setting('app.user_agent', true), ''));
            RETURN CASE WHEN TG_OP = 'DELETE' THEN OLD ELSE NEW END;
        END $$;

        -- Tablas
        CREATE TABLE cms.sitio (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "entidad_id" bigint NOT NULL REFERENCES ent.entidad(id) ON DELETE RESTRICT,
            "tipo_sitio_id" bigint NOT NULL REFERENCES cms.tipo_sitio(id) ON DELETE RESTRICT,
            "dependencia_id" bigint REFERENCES ent.dependencia(id) ON DELETE RESTRICT,
            "sitio_padre_id" bigint REFERENCES cms.sitio(id) ON DELETE RESTRICT,
            "slug" varchar(120) CHECK (slug IS NULL OR slug ~ '^[a-z0-9]+(-[a-z0-9]+)*$'),
            "nombre" varchar(200) NOT NULL,
            "dominio_principal" varchar(255) UNIQUE,
            "idioma_principal_id" bigint NOT NULL REFERENCES cms.idioma(id) ON DELETE RESTRICT,
            "url_base" varchar(500) NOT NULL DEFAULT 'https://',
            "activo" boolean NOT NULL DEFAULT true,
            "analitica_id" varchar(80),
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("dominio_principal")
        );

        CREATE TABLE cms.medio (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "sitio_id" bigint NOT NULL REFERENCES cms.sitio(id) ON DELETE CASCADE,
            "tipo_medio_id" bigint NOT NULL REFERENCES cms.tipo_medio(id) ON DELETE RESTRICT,
            "nombre" varchar(250) NOT NULL,
            "ruta" varchar(1000) NOT NULL,
            "mime" varchar(120) NOT NULL,
            "bytes" bigint NOT NULL CHECK (bytes > 0),
            "ancho_px" integer CHECK (ancho_px IS NULL OR ancho_px > 0),
            "alto_px" integer CHECK (alto_px IS NULL OR alto_px > 0),
            "alt_defecto" text,
            "credito" varchar(300),
            "licencia" varchar(120),
            "hash_sha256" varchar(64) CHECK (hash_sha256 ~ '^[0-9a-f]{64}$'),
            "idioma_id" bigint REFERENCES cms.idioma(id) ON DELETE RESTRICT,
            "subido_por" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "es_publico" boolean NOT NULL DEFAULT true,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("sitio_id", "ruta")
        );

        CREATE TABLE cms.medio_variante (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "medio_id" bigint NOT NULL REFERENCES cms.medio(id) ON DELETE CASCADE,
            "sufijo" varchar(40) NOT NULL,
            "ruta" varchar(1000) NOT NULL,
            "formato" varchar(20) NOT NULL,
            "ancho_px" integer CHECK (ancho_px IS NULL OR ancho_px > 0),
            "alto_px" integer CHECK (alto_px IS NULL OR alto_px > 0),
            "bytes" bigint CHECK (bytes IS NULL OR bytes > 0),
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("medio_id", "sufijo")
        );

        -- Índices
        CREATE INDEX IF NOT EXISTS ix_cms_sitio_entidad_id ON cms.sitio ("entidad_id");
        CREATE INDEX IF NOT EXISTS ix_cms_sitio_tipo_sitio_id ON cms.sitio ("tipo_sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_sitio_dependencia_id ON cms.sitio ("dependencia_id");
        CREATE INDEX IF NOT EXISTS ix_cms_sitio_sitio_padre_id ON cms.sitio ("sitio_padre_id");
        CREATE INDEX IF NOT EXISTS ix_cms_sitio_idioma_principal_id ON cms.sitio ("idioma_principal_id");
        CREATE INDEX IF NOT EXISTS ix_cms_sitio_created_by ON cms.sitio ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_sitio_updated_by ON cms.sitio ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_medio_sitio_id ON cms.medio ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_medio_tipo_medio_id ON cms.medio ("tipo_medio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_medio_idioma_id ON cms.medio ("idioma_id");
        CREATE INDEX IF NOT EXISTS ix_cms_medio_subido_por ON cms.medio ("subido_por");
        CREATE INDEX IF NOT EXISTS ix_cms_medio_created_by ON cms.medio ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_medio_updated_by ON cms.medio ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_medio_variante_medio_id ON cms.medio_variante ("medio_id");
        CREATE UNIQUE INDEX uq_sitio_principal ON cms.sitio (entidad_id) WHERE dependencia_id IS NULL;
        CREATE UNIQUE INDEX uq_sitio_micrositio ON cms.sitio (dependencia_id) WHERE dependencia_id IS NOT NULL;
        CREATE UNIQUE INDEX uq_sitio_slug ON cms.sitio (entidad_id, slug) WHERE slug IS NOT NULL;

        -- Disparadores
        CREATE TRIGGER trg_sitio_upd BEFORE UPDATE ON cms.sitio FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_medio_upd BEFORE UPDATE ON cms.medio FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_sitio_valido BEFORE INSERT OR UPDATE ON cms.sitio FOR EACH ROW EXECUTE FUNCTION cms.validar_sitio();
        CREATE TRIGGER trg_medio_audit AFTER INSERT OR UPDATE OR DELETE ON cms.medio FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();

        -- Comentarios de trazabilidad
        COMMENT ON TABLE cms.sitio IS 'Sitio administrado por el CMS: el principal de la entidad o un micrositio de dependencia. | Fuente: Decreto 2106/2019 art. 14; Res.1519/2020 Anexo 2 §2.1 y §2.4; matriz filas 17-20';
        COMMENT ON COLUMN cms.sitio."entidad_id" IS 'Columna entidad_id de cms.sitio.';
        COMMENT ON COLUMN cms.sitio."tipo_sitio_id" IS 'Columna tipo_sitio_id de cms.sitio.';
        COMMENT ON COLUMN cms.sitio."dependencia_id" IS 'Dependencia, alcaldía local o secretaría dueña del micrositio; NULL en el sitio principal';
        COMMENT ON COLUMN cms.sitio."sitio_padre_id" IS 'Sitio principal al que se subordina un micrositio';
        COMMENT ON COLUMN cms.sitio."slug" IS 'Ruta del micrositio bajo /dependencias/{slug}; NULL en el sitio principal';
        COMMENT ON COLUMN cms.sitio."nombre" IS 'ITA filas 20 | Anexo 2 §2.2.1 num. 2';
        COMMENT ON COLUMN cms.sitio."dominio_principal" IS 'Dominio canónico del sitio principal (Decreto 2106/2019 art. 14); NULL en micrositios servidos por ruta';
        COMMENT ON COLUMN cms.sitio."idioma_principal_id" IS 'ITA filas 13';
        COMMENT ON COLUMN cms.sitio."url_base" IS 'Columna url_base de cms.sitio.';
        COMMENT ON COLUMN cms.sitio."activo" IS 'Columna activo de cms.sitio.';
        COMMENT ON COLUMN cms.sitio."analitica_id" IS 'Identificador de analítica web (sin datos personales)';
        COMMENT ON COLUMN cms.sitio."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.sitio."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.sitio."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.sitio."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.sitio."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.sitio."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.medio IS 'Recurso de la mediateca (imagen, video, audio o documento). | Fuente: Res.1519/2020 Anexo 1 CC1, CC6, CC12; matriz filas 6, 14, 19';
        COMMENT ON COLUMN cms.medio."sitio_id" IS 'Columna sitio_id de cms.medio.';
        COMMENT ON COLUMN cms.medio."tipo_medio_id" IS 'Columna tipo_medio_id de cms.medio.';
        COMMENT ON COLUMN cms.medio."nombre" IS 'Columna nombre de cms.medio.';
        COMMENT ON COLUMN cms.medio."ruta" IS 'Ruta del archivo en el almacenamiento (S3/MinIO o disco local)';
        COMMENT ON COLUMN cms.medio."mime" IS 'ITA filas 14 | Res.1519/2020 Anexo 1 CC1-CC32';
        COMMENT ON COLUMN cms.medio."bytes" IS 'Columna bytes de cms.medio.';
        COMMENT ON COLUMN cms.medio."ancho_px" IS 'Columna ancho_px de cms.medio.';
        COMMENT ON COLUMN cms.medio."alto_px" IS 'Columna alto_px de cms.medio.';
        COMMENT ON COLUMN cms.medio."alt_defecto" IS 'ITA filas 6 | Res.1519/2020 Anexo 1 CC1';
        COMMENT ON COLUMN cms.medio."credito" IS 'Columna credito de cms.medio.';
        COMMENT ON COLUMN cms.medio."licencia" IS 'ITA filas 19 | Res.1519/2020 Anexo 2 §2.2.3 (derechos de autor)';
        COMMENT ON COLUMN cms.medio."hash_sha256" IS 'Integridad del archivo (Acuerdo AGN 001/2024 art. 3.1.4)';
        COMMENT ON COLUMN cms.medio."idioma_id" IS 'Columna idioma_id de cms.medio.';
        COMMENT ON COLUMN cms.medio."subido_por" IS 'Columna subido_por de cms.medio.';
        COMMENT ON COLUMN cms.medio."es_publico" IS 'Columna es_publico de cms.medio.';
        COMMENT ON COLUMN cms.medio."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.medio."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.medio."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.medio."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.medio."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.medio."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.medio_variante IS 'Variante generada de un medio (tamaños y formatos responsivos). | Fuente: Res.1519/2020 Anexo 1 CC4 (contenido ampliable)';
        COMMENT ON COLUMN cms.medio_variante."medio_id" IS 'Columna medio_id de cms.medio_variante.';
        COMMENT ON COLUMN cms.medio_variante."sufijo" IS 'Ej.: 320w, 768w, webp';
        COMMENT ON COLUMN cms.medio_variante."ruta" IS 'Columna ruta de cms.medio_variante.';
        COMMENT ON COLUMN cms.medio_variante."formato" IS 'Columna formato de cms.medio_variante.';
        COMMENT ON COLUMN cms.medio_variante."ancho_px" IS 'Columna ancho_px de cms.medio_variante.';
        COMMENT ON COLUMN cms.medio_variante."alto_px" IS 'Columna alto_px de cms.medio_variante.';
        COMMENT ON COLUMN cms.medio_variante."bytes" IS 'Columna bytes de cms.medio_variante.';
        COMMENT ON COLUMN cms.medio_variante."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.medio_variante."created_at" IS 'Fecha de creación del registro de enlace.';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP TABLE IF EXISTS cms.medio_variante CASCADE;
        DROP TABLE IF EXISTS cms.medio CASCADE;
        DROP TABLE IF EXISTS cms.sitio CASCADE;
        DROP FUNCTION IF EXISTS cms.validar_sitio() CASCADE;
        DROP FUNCTION IF EXISTS cms.registrar_cambio() CASCADE;
        SQL);
    }
};
