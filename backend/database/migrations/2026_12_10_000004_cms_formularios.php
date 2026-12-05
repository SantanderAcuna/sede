<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.1 · CMS editorial — Formularios configurables, campos y opciones.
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
        CREATE TABLE cms.formulario (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "sitio_id" bigint NOT NULL REFERENCES cms.sitio(id) ON DELETE CASCADE,
            "clave" varchar(80) NOT NULL,
            "nombre" varchar(200) NOT NULL,
            "accion" varchar(500) NOT NULL,
            "metodo" varchar(10) NOT NULL DEFAULT 'POST' CHECK (metodo in ('GET','POST')),
            "mensaje_exito" text NOT NULL,
            "mensaje_error" text NOT NULL,
            "activo" boolean NOT NULL DEFAULT true,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("sitio_id", "clave")
        );

        CREATE TABLE cms.formulario_campo (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "formulario_id" bigint NOT NULL REFERENCES cms.formulario(id) ON DELETE CASCADE,
            "tipo_campo_id" bigint NOT NULL REFERENCES cms.tipo_campo(id) ON DELETE RESTRICT,
            "nombre" varchar(80) NOT NULL CHECK (nombre ~ '^[a-z][a-z0-9_]*$'),
            "etiqueta" varchar(200) NOT NULL,
            "ayuda" text,
            "requerido" boolean NOT NULL DEFAULT false,
            "orden" smallint NOT NULL DEFAULT 0,
            "patron_validacion" varchar(500),
            "mensaje_error" text,
            "valor_defecto" varchar(500),
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("formulario_id", "nombre")
        );

        CREATE TABLE cms.campo_opcion (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "campo_id" bigint NOT NULL REFERENCES cms.formulario_campo(id) ON DELETE CASCADE,
            "valor" varchar(200) NOT NULL,
            "etiqueta" varchar(200) NOT NULL,
            "orden" smallint NOT NULL DEFAULT 0,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("campo_id", "valor")
        );

        -- Índices
        CREATE INDEX IF NOT EXISTS ix_cms_formulario_sitio_id ON cms.formulario ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_formulario_created_by ON cms.formulario ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_formulario_updated_by ON cms.formulario ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_formulario_campo_formulario_id ON cms.formulario_campo ("formulario_id");
        CREATE INDEX IF NOT EXISTS ix_cms_formulario_campo_tipo_campo_id ON cms.formulario_campo ("tipo_campo_id");
        CREATE INDEX IF NOT EXISTS ix_cms_campo_opcion_campo_id ON cms.campo_opcion ("campo_id");

        -- Disparadores
        CREATE TRIGGER trg_formulario_upd BEFORE UPDATE ON cms.formulario FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();

        -- Comentarios de trazabilidad
        COMMENT ON TABLE cms.formulario IS 'Formulario configurable publicado en una página. | Fuente: Res.1519/2020 Anexo 1 CC15; matriz fila 10';
        COMMENT ON COLUMN cms.formulario."sitio_id" IS 'Columna sitio_id de cms.formulario.';
        COMMENT ON COLUMN cms.formulario."clave" IS 'Columna clave de cms.formulario.';
        COMMENT ON COLUMN cms.formulario."nombre" IS 'Columna nombre de cms.formulario.';
        COMMENT ON COLUMN cms.formulario."accion" IS 'Columna accion de cms.formulario.';
        COMMENT ON COLUMN cms.formulario."metodo" IS 'Columna metodo de cms.formulario.';
        COMMENT ON COLUMN cms.formulario."mensaje_exito" IS 'Columna mensaje_exito de cms.formulario.';
        COMMENT ON COLUMN cms.formulario."mensaje_error" IS 'ITA filas 10 | Res.1519/2020 Anexo 1 CC15';
        COMMENT ON COLUMN cms.formulario."activo" IS 'Columna activo de cms.formulario.';
        COMMENT ON COLUMN cms.formulario."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.formulario."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.formulario."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.formulario."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.formulario."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.formulario."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.formulario_campo IS 'Campo de un formulario configurable (con ayudas e instrucciones). | Fuente: Res.1519/2020 Anexo 1 CC15, CC24-CC28; matriz filas 10, 11, 13';
        COMMENT ON COLUMN cms.formulario_campo."formulario_id" IS 'Columna formulario_id de cms.formulario_campo.';
        COMMENT ON COLUMN cms.formulario_campo."tipo_campo_id" IS 'Columna tipo_campo_id de cms.formulario_campo.';
        COMMENT ON COLUMN cms.formulario_campo."nombre" IS 'Columna nombre de cms.formulario_campo.';
        COMMENT ON COLUMN cms.formulario_campo."etiqueta" IS 'ITA filas 13 | Res.1519/2020 Anexo 1 CC24-CC28 (etiquetas claras)';
        COMMENT ON COLUMN cms.formulario_campo."ayuda" IS 'ITA filas 10 | Res.1519/2020 Anexo 1 CC15 (instrucciones claras)';
        COMMENT ON COLUMN cms.formulario_campo."requerido" IS 'CC15: los campos obligatorios se identifican con más de un canal (asterisco y texto) | ITA filas 10';
        COMMENT ON COLUMN cms.formulario_campo."orden" IS 'ITA filas 11';
        COMMENT ON COLUMN cms.formulario_campo."patron_validacion" IS 'Columna patron_validacion de cms.formulario_campo.';
        COMMENT ON COLUMN cms.formulario_campo."mensaje_error" IS 'ITA filas 13 | Res.1519/2020 Anexo 1 CC27 (mensajes de error comprensibles)';
        COMMENT ON COLUMN cms.formulario_campo."valor_defecto" IS 'Columna valor_defecto de cms.formulario_campo.';
        COMMENT ON COLUMN cms.formulario_campo."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.formulario_campo."created_at" IS 'Fecha de creación del registro de enlace.';
        COMMENT ON TABLE cms.campo_opcion IS 'Opción de un campo de selección. | Fuente: Res.1519/2020 Anexo 1 CC15; matriz fila 10';
        COMMENT ON COLUMN cms.campo_opcion."campo_id" IS 'Columna campo_id de cms.campo_opcion.';
        COMMENT ON COLUMN cms.campo_opcion."valor" IS 'Columna valor de cms.campo_opcion.';
        COMMENT ON COLUMN cms.campo_opcion."etiqueta" IS 'Columna etiqueta de cms.campo_opcion.';
        COMMENT ON COLUMN cms.campo_opcion."orden" IS 'Columna orden de cms.campo_opcion.';
        COMMENT ON COLUMN cms.campo_opcion."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.campo_opcion."created_at" IS 'Fecha de creación del registro de enlace.';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP TABLE IF EXISTS cms.campo_opcion CASCADE;
        DROP TABLE IF EXISTS cms.formulario_campo CASCADE;
        DROP TABLE IF EXISTS cms.formulario CASCADE;
        SQL);
    }
};
