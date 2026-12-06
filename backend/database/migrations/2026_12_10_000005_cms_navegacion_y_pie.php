<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.1 · CMS editorial — Menús anidados y pie de página completo.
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
        CREATE OR REPLACE FUNCTION cms.validar_telefono_contacto() RETURNS trigger LANGUAGE plpgsql AS $$
        DECLARE
            v_codigo text;
        BEGIN
            SELECT tc.codigo INTO v_codigo FROM cms.tipo_contacto tc WHERE tc.id = NEW.tipo_contacto_id;
            IF v_codigo IN ('conmutador','linea_gratuita','linea_anticorrupcion','servicio_ciudadania','canal_fisico') THEN
                IF NEW.valor !~ '^\+57[0-9]{7,10}$' AND NEW.valor !~ '^01[89]000[0-9]{4,7}$' THEN
                    RAISE EXCEPTION 'Telefono % sin prefijo +57 ni formato 018000/019000 (matriz ITA fila 23, Anexo 2 §2.2.1 num. 4)', NEW.valor
                        USING ERRCODE = 'check_violation';
                END IF;
            END IF;
            RETURN NEW;
        END $$;

        CREATE OR REPLACE FUNCTION cms.validar_profundidad_menu() RETURNS trigger LANGUAGE plpgsql AS $$
        DECLARE
            nivel integer := 1;
            actual bigint := NEW.menu_item_padre_id;
            maximo integer;
        BEGIN
            SELECT maxima_profundidad INTO maximo FROM cms.menu WHERE id = NEW.menu_id;
            WHILE actual IS NOT NULL LOOP
                nivel := nivel + 1;
                IF nivel > maximo THEN
                    RAISE EXCEPTION 'El menú admite % niveles; el ítem supera el máximo (CC13)', maximo
                        USING ERRCODE = 'check_violation';
                END IF;
                SELECT menu_item_padre_id INTO actual FROM cms.menu_item WHERE id = actual;
            END LOOP;
            RETURN NEW;
        END $$;

        -- Tablas
        CREATE TABLE cms.menu (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "sitio_id" bigint NOT NULL REFERENCES cms.sitio(id) ON DELETE CASCADE,
            "ubicacion_menu_id" bigint NOT NULL REFERENCES cms.ubicacion_menu(id) ON DELETE RESTRICT,
            "clave" varchar(80) NOT NULL,
            "nombre" varchar(150) NOT NULL,
            "descripcion" text,
            "maxima_profundidad" smallint NOT NULL DEFAULT 3 CHECK (maxima_profundidad between 1 and 5),
            "es_visible" boolean NOT NULL DEFAULT true,
            "orden" smallint NOT NULL DEFAULT 0,
            "fecha_publicacion" timestamptz,
            "retirado_en" timestamptz,
            "motivo_retiro" text,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("sitio_id", "clave")
        );

        CREATE TABLE cms.menu_item (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "menu_id" bigint NOT NULL REFERENCES cms.menu(id) ON DELETE CASCADE,
            "menu_item_padre_id" bigint REFERENCES cms.menu_item(id) ON DELETE RESTRICT,
            "pagina_id" bigint REFERENCES cms.pagina(id) ON DELETE SET NULL,
            "etiqueta" varchar(200) NOT NULL,
            "url_externa" varchar(1000),
            "orden" smallint NOT NULL DEFAULT 0,
            "icono" varchar(80),
            "target" varchar(10) NOT NULL DEFAULT '_self' CHECK (target in ('_self','_blank')),
            "rel" varchar(60),
            "es_visible" boolean NOT NULL DEFAULT true,
            "rol_editorial_requerido_id" bigint REFERENCES cms.rol_editorial(id) ON DELETE RESTRICT,
            "vigente_desde" date,
            "vigente_hasta" date,
            "fecha_publicacion" timestamptz,
            "retirado_en" timestamptz,
            "motivo_retiro" text,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("menu_id", "menu_item_padre_id", "orden"),
            CONSTRAINT ck_item_destino CHECK (pagina_id IS NOT NULL OR url_externa IS NOT NULL),
            CONSTRAINT ck_item_padre_no_self CHECK (menu_item_padre_id IS NULL OR menu_item_padre_id <> id),
            CONSTRAINT ck_item_vigencia CHECK (vigente_hasta IS NULL OR vigente_desde IS NULL OR vigente_hasta >= vigente_desde)
        );

        CREATE TABLE cms.pie_pagina (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "sitio_id" bigint NOT NULL REFERENCES cms.sitio(id) ON DELETE CASCADE,
            "entidad_id" bigint NOT NULL REFERENCES ent.entidad(id) ON DELETE RESTRICT,
            "nombre_entidad" varchar(255) NOT NULL,
            "nit" varchar(20),
            "direccion" varchar(300) NOT NULL,
            "departamento" varchar(120),
            "municipio_distrito" varchar(120) NOT NULL,
            "logo_portal_id" bigint REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "logo_marca_pais_id" bigint REFERENCES cms.medio(id) ON DELETE RESTRICT,
            "url_mapa_sitio" varchar(500),
            "url_mapa_sitio_xml" varchar(500),
            "texto_legal" text,
            "habilitado" boolean NOT NULL DEFAULT true,
            "version" smallint NOT NULL DEFAULT 1,
            "fecha_publicacion" timestamptz,
            "retirado_en" timestamptz,
            "motivo_retiro" text,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("sitio_id", "version")
        );

        CREATE TABLE cms.pie_columna (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "pie_pagina_id" bigint NOT NULL REFERENCES cms.pie_pagina(id) ON DELETE CASCADE,
            "ubicacion_pie_id" bigint NOT NULL REFERENCES cms.ubicacion_pie(id) ON DELETE RESTRICT,
            "titulo" varchar(150) NOT NULL,
            "orden" smallint NOT NULL DEFAULT 0,
            "ancho_relativo" smallint NOT NULL DEFAULT 3 CHECK (ancho_relativo between 1 and 12),
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("pie_pagina_id", "ubicacion_pie_id", "orden")
        );

        CREATE TABLE cms.pie_enlace (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "pie_columna_id" bigint NOT NULL REFERENCES cms.pie_columna(id) ON DELETE CASCADE,
            "tipo_enlace_id" bigint NOT NULL REFERENCES cms.tipo_enlace(id) ON DELETE RESTRICT,
            "pagina_id" bigint REFERENCES cms.pagina(id) ON DELETE SET NULL,
            "etiqueta" varchar(200) NOT NULL,
            "url" varchar(1000),
            "orden" smallint NOT NULL DEFAULT 0,
            "abre_nueva_ventana" boolean NOT NULL DEFAULT false,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("pie_columna_id", "orden"),
            CONSTRAINT ck_pie_enlace_destino CHECK (url IS NOT NULL OR pagina_id IS NOT NULL)
        );

        CREATE TABLE cms.pie_contacto (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "pie_pagina_id" bigint NOT NULL REFERENCES cms.pie_pagina(id) ON DELETE CASCADE,
            "tipo_contacto_id" bigint NOT NULL REFERENCES cms.tipo_contacto(id) ON DELETE RESTRICT,
            "etiqueta" varchar(200) NOT NULL,
            "valor" varchar(500) NOT NULL,
            "orden" smallint NOT NULL DEFAULT 0,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("pie_pagina_id", "tipo_contacto_id", "orden")
        );

        CREATE TABLE cms.pie_red_social (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "pie_pagina_id" bigint NOT NULL REFERENCES cms.pie_pagina(id) ON DELETE CASCADE,
            "red_id" bigint NOT NULL REFERENCES ref.redes_sociales(id) ON DELETE RESTRICT,
            "url" varchar(500) NOT NULL,
            "etiqueta" varchar(120) NOT NULL,
            "orden" smallint NOT NULL DEFAULT 0,
            "conforme_gestion_documental" boolean NOT NULL DEFAULT false,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("pie_pagina_id", "red_id")
        );

        -- Índices
        CREATE INDEX IF NOT EXISTS ix_cms_menu_sitio_id ON cms.menu ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_menu_ubicacion_menu_id ON cms.menu ("ubicacion_menu_id");
        CREATE INDEX IF NOT EXISTS ix_cms_menu_created_by ON cms.menu ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_menu_updated_by ON cms.menu ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_pagina_sitio_id ON cms.pie_pagina ("sitio_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_pagina_entidad_id ON cms.pie_pagina ("entidad_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_pagina_logo_portal_id ON cms.pie_pagina ("logo_portal_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_pagina_logo_marca_pais_id ON cms.pie_pagina ("logo_marca_pais_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_pagina_created_by ON cms.pie_pagina ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_pagina_updated_by ON cms.pie_pagina ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_columna_pie_pagina_id ON cms.pie_columna ("pie_pagina_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_columna_ubicacion_pie_id ON cms.pie_columna ("ubicacion_pie_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_contacto_pie_pagina_id ON cms.pie_contacto ("pie_pagina_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_contacto_tipo_contacto_id ON cms.pie_contacto ("tipo_contacto_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_red_social_pie_pagina_id ON cms.pie_red_social ("pie_pagina_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_red_social_red_id ON cms.pie_red_social ("red_id");
        CREATE INDEX IF NOT EXISTS ix_cms_menu_item_menu_id ON cms.menu_item ("menu_id");
        CREATE INDEX IF NOT EXISTS ix_cms_menu_item_menu_item_padre_id ON cms.menu_item ("menu_item_padre_id");
        CREATE INDEX IF NOT EXISTS ix_cms_menu_item_pagina_id ON cms.menu_item ("pagina_id");
        CREATE INDEX IF NOT EXISTS ix_cms_menu_item_rol_editorial_requerido_id ON cms.menu_item ("rol_editorial_requerido_id");
        CREATE INDEX IF NOT EXISTS ix_cms_menu_item_created_by ON cms.menu_item ("created_by");
        CREATE INDEX IF NOT EXISTS ix_cms_menu_item_updated_by ON cms.menu_item ("updated_by");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_enlace_pie_columna_id ON cms.pie_enlace ("pie_columna_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_enlace_tipo_enlace_id ON cms.pie_enlace ("tipo_enlace_id");
        CREATE INDEX IF NOT EXISTS ix_cms_pie_enlace_pagina_id ON cms.pie_enlace ("pagina_id");

        -- Disparadores
        CREATE TRIGGER trg_menu_upd BEFORE UPDATE ON cms.menu FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_menu_nodel BEFORE DELETE ON cms.menu FOR EACH ROW EXECUTE FUNCTION public.bloquear_borrado_publicado();
        CREATE TRIGGER trg_pie_pagina_upd BEFORE UPDATE ON cms.pie_pagina FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_pie_pagina_nodel BEFORE DELETE ON cms.pie_pagina FOR EACH ROW EXECUTE FUNCTION public.bloquear_borrado_publicado();
        CREATE TRIGGER trg_menu_item_upd BEFORE UPDATE ON cms.menu_item FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_menu_item_nodel BEFORE DELETE ON cms.menu_item FOR EACH ROW EXECUTE FUNCTION public.bloquear_borrado_publicado();
        CREATE TRIGGER trg_pie_contacto_telefono BEFORE INSERT OR UPDATE ON cms.pie_contacto FOR EACH ROW EXECUTE FUNCTION cms.validar_telefono_contacto();
        CREATE TRIGGER trg_menu_profundidad BEFORE INSERT OR UPDATE ON cms.menu_item FOR EACH ROW EXECUTE FUNCTION cms.validar_profundidad_menu();
        CREATE TRIGGER trg_menu_audit AFTER INSERT OR UPDATE OR DELETE ON cms.menu FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();
        CREATE TRIGGER trg_menu_item_audit AFTER INSERT OR UPDATE OR DELETE ON cms.menu_item FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();
        CREATE TRIGGER trg_pie_pagina_audit AFTER INSERT OR UPDATE OR DELETE ON cms.pie_pagina FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();
        CREATE TRIGGER trg_pie_contacto_audit AFTER INSERT OR UPDATE OR DELETE ON cms.pie_contacto FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();
        CREATE TRIGGER trg_pie_enlace_audit AFTER INSERT OR UPDATE OR DELETE ON cms.pie_enlace FOR EACH ROW EXECUTE FUNCTION cms.registrar_cambio();

        -- Comentarios de trazabilidad
        COMMENT ON TABLE cms.menu IS 'Menú del sitio administrado desde el panel. | Fuente: Res.1519/2020 Anexo 2 §2.1.1, §2.4; matriz filas 17, 34-36';
        COMMENT ON COLUMN cms.menu."sitio_id" IS 'Columna sitio_id de cms.menu.';
        COMMENT ON COLUMN cms.menu."ubicacion_menu_id" IS 'Columna ubicacion_menu_id de cms.menu.';
        COMMENT ON COLUMN cms.menu."clave" IS 'Columna clave de cms.menu.';
        COMMENT ON COLUMN cms.menu."nombre" IS 'ITA filas 34-36 | Res.1519/2020 Anexo 2 §2.4 (mínimo tres menús destacados)';
        COMMENT ON COLUMN cms.menu."descripcion" IS 'Columna descripcion de cms.menu.';
        COMMENT ON COLUMN cms.menu."maxima_profundidad" IS 'ITA filas 9 | Res.1519/2020 Anexo 1 CC13 (navegación coherente)';
        COMMENT ON COLUMN cms.menu."es_visible" IS 'Columna es_visible de cms.menu.';
        COMMENT ON COLUMN cms.menu."orden" IS 'Columna orden de cms.menu.';
        COMMENT ON COLUMN cms.menu."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.menu."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.menu."fecha_publicacion" IS 'Fecha de publicación (NULL = no visible al público).';
        COMMENT ON COLUMN cms.menu."retirado_en" IS 'Fecha de retiro lógico; lo publicado no se elimina.';
        COMMENT ON COLUMN cms.menu."motivo_retiro" IS 'Motivo del retiro lógico (Res. 1519/2020 art. 5).';
        COMMENT ON COLUMN cms.menu."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.menu."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.menu."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.menu."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.pie_pagina IS 'Pie de página del sitio administrado desde el panel. | Fuente: Res.1519/2020 Anexo 2 §2.2.1-2.2.4; matriz filas 18-33';
        COMMENT ON COLUMN cms.pie_pagina."sitio_id" IS 'Columna sitio_id de cms.pie_pagina.';
        COMMENT ON COLUMN cms.pie_pagina."entidad_id" IS 'Columna entidad_id de cms.pie_pagina.';
        COMMENT ON COLUMN cms.pie_pagina."nombre_entidad" IS 'ITA filas 20 | Anexo 2 §2.2.1 num. 2';
        COMMENT ON COLUMN cms.pie_pagina."nit" IS 'Columna nit de cms.pie_pagina.';
        COMMENT ON COLUMN cms.pie_pagina."direccion" IS 'ITA filas 20 | Anexo 2 §2.2.1 num. 2';
        COMMENT ON COLUMN cms.pie_pagina."departamento" IS 'ITA filas 20';
        COMMENT ON COLUMN cms.pie_pagina."municipio_distrito" IS 'ITA filas 20';
        COMMENT ON COLUMN cms.pie_pagina."logo_portal_id" IS 'ITA filas 19 | Anexo 2 §2.2.1 num. 1';
        COMMENT ON COLUMN cms.pie_pagina."logo_marca_pais_id" IS 'ITA filas 19 | Anexo 2 §2.2.1 num. 1';
        COMMENT ON COLUMN cms.pie_pagina."url_mapa_sitio" IS 'ITA filas 28 | Anexo 2 §2.2.1 num. 4';
        COMMENT ON COLUMN cms.pie_pagina."url_mapa_sitio_xml" IS 'ITA filas 28 | Res.1519/2020 Anexo 1 CC12 (sitemap.xml)';
        COMMENT ON COLUMN cms.pie_pagina."texto_legal" IS 'ITA filas 29-33';
        COMMENT ON COLUMN cms.pie_pagina."habilitado" IS 'El pie de página es obligatorio (Anexo 2 §2.2.1); solo se desactiva en pruebas | ITA filas 18';
        COMMENT ON COLUMN cms.pie_pagina."version" IS 'Columna version de cms.pie_pagina.';
        COMMENT ON COLUMN cms.pie_pagina."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.pie_pagina."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.pie_pagina."fecha_publicacion" IS 'Fecha de publicación (NULL = no visible al público).';
        COMMENT ON COLUMN cms.pie_pagina."retirado_en" IS 'Fecha de retiro lógico; lo publicado no se elimina.';
        COMMENT ON COLUMN cms.pie_pagina."motivo_retiro" IS 'Motivo del retiro lógico (Res. 1519/2020 art. 5).';
        COMMENT ON COLUMN cms.pie_pagina."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.pie_pagina."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.pie_pagina."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.pie_pagina."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.pie_columna IS 'Columna del pie de página. | Fuente: Res.1519/2020 Anexo 2 §2.2.2; matriz fila 22';
        COMMENT ON COLUMN cms.pie_columna."pie_pagina_id" IS 'Columna pie_pagina_id de cms.pie_columna.';
        COMMENT ON COLUMN cms.pie_columna."ubicacion_pie_id" IS 'Columna ubicacion_pie_id de cms.pie_columna.';
        COMMENT ON COLUMN cms.pie_columna."titulo" IS 'ITA filas 22 | Anexo 2 §2.2.2 (datos de contacto)';
        COMMENT ON COLUMN cms.pie_columna."orden" IS 'Columna orden de cms.pie_columna.';
        COMMENT ON COLUMN cms.pie_columna."ancho_relativo" IS 'Columna ancho_relativo de cms.pie_columna.';
        COMMENT ON COLUMN cms.pie_columna."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.pie_columna."created_at" IS 'Fecha de creación del registro de enlace.';
        COMMENT ON TABLE cms.pie_contacto IS 'Dato de contacto publicado en el pie de página. | Fuente: Res.1519/2020 Anexo 2 §2.2.1-2.2.2; matriz filas 22-27';
        COMMENT ON COLUMN cms.pie_contacto."pie_pagina_id" IS 'Columna pie_pagina_id de cms.pie_contacto.';
        COMMENT ON COLUMN cms.pie_contacto."tipo_contacto_id" IS 'Columna tipo_contacto_id de cms.pie_contacto.';
        COMMENT ON COLUMN cms.pie_contacto."etiqueta" IS 'ITA filas 22 | Anexo 2 §2.2.2';
        COMMENT ON COLUMN cms.pie_contacto."valor" IS 'ITA filas 22-27 | Anexo 2 §2.2.1 num. 4 y §2.2.2; matriz filas 22-27';
        COMMENT ON COLUMN cms.pie_contacto."orden" IS 'Columna orden de cms.pie_contacto.';
        COMMENT ON COLUMN cms.pie_contacto."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.pie_contacto."created_at" IS 'Fecha de creación del registro de enlace.';
        COMMENT ON TABLE cms.pie_red_social IS 'Red social enlazada en el pie de página. | Fuente: Res.1519/2020 Anexo 2 §2.2.1 num. 3; matriz fila 21';
        COMMENT ON COLUMN cms.pie_red_social."pie_pagina_id" IS 'Columna pie_pagina_id de cms.pie_red_social.';
        COMMENT ON COLUMN cms.pie_red_social."red_id" IS 'Columna red_id de cms.pie_red_social.';
        COMMENT ON COLUMN cms.pie_red_social."url" IS 'ITA filas 21 | Anexo 2 §2.2.1 num. 3';
        COMMENT ON COLUMN cms.pie_red_social."etiqueta" IS 'Columna etiqueta de cms.pie_red_social.';
        COMMENT ON COLUMN cms.pie_red_social."orden" IS 'Columna orden de cms.pie_red_social.';
        COMMENT ON COLUMN cms.pie_red_social."conforme_gestion_documental" IS 'Red social usada para gestión documental (Ley 594/2000; Acuerdo AGN 001/2024) | ITA filas 21';
        COMMENT ON COLUMN cms.pie_red_social."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.pie_red_social."created_at" IS 'Fecha de creación del registro de enlace.';
        COMMENT ON TABLE cms.menu_item IS 'Ítem de un menú (árbol de navegación). | Fuente: Res.1519/2020 Anexo 2 §2.1.1, §2.4; matriz filas 11, 13, 17, 34-36';
        COMMENT ON COLUMN cms.menu_item."menu_id" IS 'Columna menu_id de cms.menu_item.';
        COMMENT ON COLUMN cms.menu_item."menu_item_padre_id" IS 'Columna menu_item_padre_id de cms.menu_item.';
        COMMENT ON COLUMN cms.menu_item."pagina_id" IS 'Destino interno; si es NULL se usa url_externa';
        COMMENT ON COLUMN cms.menu_item."etiqueta" IS 'ITA filas 13,34-36 | Res.1519/2020 Anexo 2 §2.4; Res.1519/2020 Anexo 1 CC13';
        COMMENT ON COLUMN cms.menu_item."url_externa" IS 'ITA filas 17 | Anexo 2 §2.1.1 (GOV.CO)';
        COMMENT ON COLUMN cms.menu_item."orden" IS 'ITA filas 11 | Res.1519/2020 Anexo 1 CC11, CC14';
        COMMENT ON COLUMN cms.menu_item."icono" IS 'Columna icono de cms.menu_item.';
        COMMENT ON COLUMN cms.menu_item."target" IS 'Columna target de cms.menu_item.';
        COMMENT ON COLUMN cms.menu_item."rel" IS 'Columna rel de cms.menu_item.';
        COMMENT ON COLUMN cms.menu_item."es_visible" IS 'Columna es_visible de cms.menu_item.';
        COMMENT ON COLUMN cms.menu_item."rol_editorial_requerido_id" IS 'Columna rol_editorial_requerido_id de cms.menu_item.';
        COMMENT ON COLUMN cms.menu_item."vigente_desde" IS 'Columna vigente_desde de cms.menu_item.';
        COMMENT ON COLUMN cms.menu_item."vigente_hasta" IS 'Columna vigente_hasta de cms.menu_item.';
        COMMENT ON COLUMN cms.menu_item."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.menu_item."uuid" IS 'Identificador externo UUIDv7 (uuidv7()).';
        COMMENT ON COLUMN cms.menu_item."fecha_publicacion" IS 'Fecha de publicación (NULL = no visible al público).';
        COMMENT ON COLUMN cms.menu_item."retirado_en" IS 'Fecha de retiro lógico; lo publicado no se elimina.';
        COMMENT ON COLUMN cms.menu_item."motivo_retiro" IS 'Motivo del retiro lógico (Res. 1519/2020 art. 5).';
        COMMENT ON COLUMN cms.menu_item."created_at" IS 'Fecha de creación del registro.';
        COMMENT ON COLUMN cms.menu_item."updated_at" IS 'Fecha de última actualización (trigger set_updated_at).';
        COMMENT ON COLUMN cms.menu_item."created_by" IS 'Usuario que creó el registro (public.users).';
        COMMENT ON COLUMN cms.menu_item."updated_by" IS 'Usuario que actualizó el registro (public.users).';
        COMMENT ON TABLE cms.pie_enlace IS 'Enlace publicado en una columna del pie de página. | Fuente: Res.1519/2020 Anexo 2 §2.2.2; Res.1519/2020 Anexo 1 CC13; matriz filas 13, 29-33';
        COMMENT ON COLUMN cms.pie_enlace."pie_columna_id" IS 'Columna pie_columna_id de cms.pie_enlace.';
        COMMENT ON COLUMN cms.pie_enlace."tipo_enlace_id" IS 'Columna tipo_enlace_id de cms.pie_enlace.';
        COMMENT ON COLUMN cms.pie_enlace."pagina_id" IS 'Columna pagina_id de cms.pie_enlace.';
        COMMENT ON COLUMN cms.pie_enlace."etiqueta" IS 'ITA filas 13 | Res.1519/2020 Anexo 1 CC13 (lenguaje claro)';
        COMMENT ON COLUMN cms.pie_enlace."url" IS 'Columna url de cms.pie_enlace.';
        COMMENT ON COLUMN cms.pie_enlace."orden" IS 'Columna orden de cms.pie_enlace.';
        COMMENT ON COLUMN cms.pie_enlace."abre_nueva_ventana" IS 'Columna abre_nueva_ventana de cms.pie_enlace.';
        COMMENT ON COLUMN cms.pie_enlace."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.pie_enlace."created_at" IS 'Fecha de creación del registro de enlace.';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP TABLE IF EXISTS cms.pie_red_social CASCADE;
        DROP TABLE IF EXISTS cms.pie_contacto CASCADE;
        DROP TABLE IF EXISTS cms.pie_enlace CASCADE;
        DROP TABLE IF EXISTS cms.pie_columna CASCADE;
        DROP TABLE IF EXISTS cms.pie_pagina CASCADE;
        DROP TABLE IF EXISTS cms.menu_item CASCADE;
        DROP TABLE IF EXISTS cms.menu CASCADE;
        DROP FUNCTION IF EXISTS cms.validar_telefono_contacto() CASCADE;
        DROP FUNCTION IF EXISTS cms.validar_profundidad_menu() CASCADE;
        SQL);
    }
};
