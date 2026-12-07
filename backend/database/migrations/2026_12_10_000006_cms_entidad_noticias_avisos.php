<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.1 · CMS editorial — Información de la entidad, noticias, avisos y redirecciones.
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
        -- Tablas
        CREATE TABLE cms.dato_entidad (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "entidad_id" bigint NOT NULL REFERENCES ent.entidad(id) ON DELETE CASCADE,
            "tipo_dato_id" bigint NOT NULL REFERENCES cms.tipo_dato_entidad(id) ON DELETE RESTRICT,
            "formato_id" bigint NOT NULL REFERENCES cms.formato_dato(id) ON DELETE RESTRICT,
            "sitio_id" bigint REFERENCES cms.sitio(id) ON DELETE SET NULL,
            "valor" text NOT NULL,
            "orden" smallint NOT NULL DEFAULT 0,
            "es_publico" boolean NOT NULL DEFAULT true,
            "actualizado_por" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "fecha_publicacion" timestamptz,
            "retirado_en" timestamptz,
            "motivo_retiro" text,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("entidad_id", "tipo_dato_id", "sitio_id")
        );

        CREATE TABLE cms.noticia (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "pagina_id" bigint NOT NULL REFERENCES cms.pagina(id) ON DELETE CASCADE,
            "categoria_noticia_id" bigint NOT NULL REFERENCES cms.categoria_noticia(id) ON DELETE RESTRICT,
            "fecha_noticia" timestamptz NOT NULL,
            "destacada" boolean NOT NULL DEFAULT false,
            "fuente" varchar(300),
            "autor_id" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "imagen_principal_id" bigint REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("pagina_id")
        );

        CREATE TABLE cms.aviso_sitio (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "sitio_id" bigint NOT NULL REFERENCES cms.sitio(id) ON DELETE CASCADE,
            "tipo_aviso_id" bigint NOT NULL REFERENCES cms.tipo_aviso(id) ON DELETE RESTRICT,
            "mensaje" text NOT NULL,
            "url_destino" varchar(1000),
            "ubicacion" varchar(20) NOT NULL DEFAULT 'cabecera' CHECK (ubicacion in ('cabecera','pie','modal')),
            "vigente_desde" timestamptz,
            "vigente_hasta" timestamptz,
            "es_visible" boolean NOT NULL DEFAULT true,
            "fecha_publicacion" timestamptz,
            "retirado_en" timestamptz,
            "motivo_retiro" text,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            CONSTRAINT ck_aviso_sitio_vigencia CHECK (vigente_hasta IS NULL OR vigente_desde IS NULL OR vigente_hasta >= vigente_desde)
        );

        CREATE TABLE cms.redireccion (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "sitio_id" bigint NOT NULL REFERENCES cms.sitio(id) ON DELETE CASCADE,
            "tipo_redireccion_id" bigint NOT NULL REFERENCES cms.tipo_redireccion(id) ON DELETE RESTRICT,
            "origen" varchar(1000) NOT NULL,
            "destino" varchar(1000) NOT NULL,
            "es_activa" boolean NOT NULL DEFAULT true,
            "creado_por" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("sitio_id", "origen")
        );

        -- Índices
        CREATE INDEX IF NOT EXISTS ix_cms_aviso_sitio_sitio_id ON cms.aviso_sitio ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_aviso_sitio_tipo_aviso_id ON cms.aviso_sitio ("tipo_aviso_id");
        CREATE INDEX IF NOT EXISTS ix_cms_aviso_sitio_created_by ON cms.aviso_sitio ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_aviso_sitio_updated_by ON cms.aviso_sitio ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_dato_entidad_entidad_id ON cms.dato_entidad ("entidad_id");
        CREATE INDEX IF NOT EXISTS ix_cms_dato_entidad_tipo_dato_id ON cms.dato_entidad ("tipo_dato_id");
        CREATE INDEX IF NOT EXISTS ix_cms_dato_entidad_formato_id ON cms.dato_entidad ("formato_id");
        CREATE INDEX IF NOT EXISTS ix_cms_dato_entidad_sitio_id ON cms.dato_entidad ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_dato_entidad_actualizado_por ON cms.dato_entidad ("actualizado_por");
        CREATE INDEX IF NOT EXISTS ix_cms_dato_entidad_created_by ON cms.dato_entidad ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_dato_entidad_updated_by ON cms.dato_entidad ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_noticia_pagina_id ON cms.noticia ("pagina_id");
        CREATE INDEX IF NOT EXISTS ix_cms_noticia_categoria_noticia_id ON cms.noticia ("categoria_noticia_id");
        CREATE INDEX IF NOT EXISTS ix_cms_noticia_autor_id ON cms.noticia ("autor_id");
        CREATE INDEX IF NOT EXISTS ix_cms_noticia_imagen_principal_id ON cms.noticia ("imagen_principal_id");
        CREATE INDEX IF NOT EXISTS ix_cms_noticia_created_by ON cms.noticia ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_noticia_updated_by ON cms.noticia ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_redireccion_sitio_id ON cms.redireccion ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_redireccion_tipo_redireccion_id ON cms.redireccion ("tipo_redireccion_id");
        CREATE INDEX IF NOT EXISTS ix_cms_redireccion_creado_por ON cms.redireccion ("creado_por");
        CREATE INDEX IF NOT EXISTS ix_cms_redireccion_created_by ON cms.redireccion ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_redireccion_updated_by ON cms.redireccion ("updated_by");

        -- Disparadores
        CREATE TRIGGER trg_aviso_sitio_upd BEFORE UPDATE ON cms.aviso_sitio FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_aviso_sitio_nodel BEFORE DELETE ON cms.aviso_sitio FOR EACH ROW EXECUTE FUNCTION public.bloquear_borrado_publicado();
        CREATE TRIGGER trg_dato_entidad_upd BEFORE UPDATE ON cms.dato_entidad FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_dato_entidad_nodel BEFORE DELETE ON cms.dato_entidad FOR EACH ROW EXECUTE FUNCTION public.bloquear_borrado_publicado();
        CREATE TRIGGER trg_noticia_upd BEFORE UPDATE ON cms.noticia FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_redireccion_upd BEFORE UPDATE ON cms.redireccion FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_dato_entidad_audit AFTER INSERT OR UPDATE OR DELETE ON cms.dato_entidad FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();
        CREATE TRIGGER trg_noticia_audit AFTER INSERT OR UPDATE OR DELETE ON cms.noticia FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();
        CREATE TRIGGER trg_aviso_sitio_audit AFTER INSERT OR UPDATE OR DELETE ON cms.aviso_sitio FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();

        -- Comentarios de trazabilidad
        COMMENT ON TABLE cms.aviso_sitio IS 'Aviso global del sitio (cabecera o alerta de mantenimiento). | Fuente: Res.1519/2020 Anexo 1 CC15; matriz fila 10';
        COMMENT ON COLUMN cms.aviso_sitio."sitio_id" IS 'Columna sitio_id de cms.aviso_sitio.';
        COMMENT ON COLUMN cms.aviso_sitio."tipo_aviso_id" IS 'Columna tipo_aviso_id de cms.aviso_sitio.';
        COMMENT ON COLUMN cms.aviso_sitio."mensaje" IS 'ITA filas 10 | Res.1519/2020 Anexo 1 CC15';
        COMMENT ON COLUMN cms.aviso_sitio."url_destino" IS 'Columna url_destino de cms.aviso_sitio.';
        COMMENT ON COLUMN cms.aviso_sitio."ubicacion" IS 'Columna ubicacion de cms.aviso_sitio.';
        COMMENT ON COLUMN cms.aviso_sitio."vigente_desde" IS 'Columna vigente_desde de cms.aviso_sitio.';
        COMMENT ON COLUMN cms.aviso_sitio."vigente_hasta" IS 'Columna vigente_hasta de cms.aviso_sitio.';
        COMMENT ON COLUMN cms.aviso_sitio."es_visible" IS 'Columna es_visible de cms.aviso_sitio.';
        COMMENT ON COLUMN cms.aviso_sitio."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.aviso_sitio."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.aviso_sitio."fecha_publicacion" IS 'Fecha de publicación (NULL = no visible al público).';
        COMMENT ON COLUMN cms.aviso_sitio."retirado_en" IS 'Fecha de retiro lógico; lo publicado no se elimina.';
        COMMENT ON COLUMN cms.aviso_sitio."motivo_retiro" IS 'Motivo del retiro lógico (Res. 1519/2020 art. 5).';
        COMMENT ON COLUMN cms.aviso_sitio."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.aviso_sitio."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.aviso_sitio."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.aviso_sitio."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.dato_entidad IS 'Dato de la entidad administrado desde el panel y publicado en el sitio. | Fuente: Ley 1712/2014 art. 9 lit. a); matriz filas 20, 38-46';
        COMMENT ON COLUMN cms.dato_entidad."entidad_id" IS 'Columna entidad_id de cms.dato_entidad.';
        COMMENT ON COLUMN cms.dato_entidad."tipo_dato_id" IS 'Columna tipo_dato_id de cms.dato_entidad.';
        COMMENT ON COLUMN cms.dato_entidad."formato_id" IS 'Columna formato_id de cms.dato_entidad.';
        COMMENT ON COLUMN cms.dato_entidad."sitio_id" IS 'Columna sitio_id de cms.dato_entidad.';
        COMMENT ON COLUMN cms.dato_entidad."valor" IS 'ITA filas 20,38-46 | Ley 1712/2014 art. 9 lit. a); Res.1519/2020 Anexo 2 §2.2 y §2.4.2 (matriz filas 20, 38-46)';
        COMMENT ON COLUMN cms.dato_entidad."orden" IS 'Columna orden de cms.dato_entidad.';
        COMMENT ON COLUMN cms.dato_entidad."es_publico" IS 'Columna es_publico de cms.dato_entidad.';
        COMMENT ON COLUMN cms.dato_entidad."actualizado_por" IS 'Columna actualizado_por de cms.dato_entidad.';
        COMMENT ON COLUMN cms.dato_entidad."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.dato_entidad."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.dato_entidad."fecha_publicacion" IS 'Fecha de publicación (NULL = no visible al público).';
        COMMENT ON COLUMN cms.dato_entidad."retirado_en" IS 'Fecha de retiro lógico; lo publicado no se elimina.';
        COMMENT ON COLUMN cms.dato_entidad."motivo_retiro" IS 'Motivo del retiro lógico (Res. 1519/2020 art. 5).';
        COMMENT ON COLUMN cms.dato_entidad."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.dato_entidad."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.dato_entidad."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.dato_entidad."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.noticia IS 'Metadatos editoriales de una noticia (el cuerpo vive en su versión de página). | Fuente: Anexo 2 §2.4.5 (sección de noticias); matriz fila 274';
        COMMENT ON COLUMN cms.noticia."pagina_id" IS 'Columna pagina_id de cms.noticia.';
        COMMENT ON COLUMN cms.noticia."categoria_noticia_id" IS 'Columna categoria_noticia_id de cms.noticia.';
        COMMENT ON COLUMN cms.noticia."fecha_noticia" IS 'ITA filas 274 | Anexo 2 §2.4.5';
        COMMENT ON COLUMN cms.noticia."destacada" IS 'ITA filas 274';
        COMMENT ON COLUMN cms.noticia."fuente" IS 'Columna fuente de cms.noticia.';
        COMMENT ON COLUMN cms.noticia."autor_id" IS 'Columna autor_id de cms.noticia.';
        COMMENT ON COLUMN cms.noticia."imagen_principal_id" IS 'Anexo 1 CC1: toda imagen requiere texto alternativo';
        COMMENT ON COLUMN cms.noticia."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.noticia."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.noticia."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.noticia."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.noticia."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.noticia."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.redireccion IS 'Redirección de una URL antigua a la ruta vigente (fuente única). | Fuente: Anexo 2 §2.4.1 f (fuente única; lo movido se redirige)';
        COMMENT ON COLUMN cms.redireccion."sitio_id" IS 'Columna sitio_id de cms.redireccion.';
        COMMENT ON COLUMN cms.redireccion."tipo_redireccion_id" IS 'Columna tipo_redireccion_id de cms.redireccion.';
        COMMENT ON COLUMN cms.redireccion."origen" IS 'Columna origen de cms.redireccion.';
        COMMENT ON COLUMN cms.redireccion."destino" IS 'Columna destino de cms.redireccion.';
        COMMENT ON COLUMN cms.redireccion."es_activa" IS 'Columna es_activa de cms.redireccion.';
        COMMENT ON COLUMN cms.redireccion."creado_por" IS 'Columna creado_por de cms.redireccion.';
        COMMENT ON COLUMN cms.redireccion."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.redireccion."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.redireccion."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.redireccion."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.redireccion."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.redireccion."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP TABLE IF EXISTS cms.redireccion CASCADE;
        DROP TABLE IF EXISTS cms.aviso_sitio CASCADE;
        DROP TABLE IF EXISTS cms.noticia CASCADE;
        DROP TABLE IF EXISTS cms.dato_entidad CASCADE;
        SQL);
    }
};
