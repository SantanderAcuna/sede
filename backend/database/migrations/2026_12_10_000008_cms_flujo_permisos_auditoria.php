<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.1 · CMS editorial — Flujo editorial de siete estados, permisos por sección y auditoría inmutable.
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
        CREATE TABLE cms.transicion_estado (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "estado_origen_id" bigint NOT NULL REFERENCES cms.estado_contenido(id) ON DELETE RESTRICT,
            "estado_destino_id" bigint NOT NULL REFERENCES cms.estado_contenido(id) ON DELETE RESTRICT,
            "rol_editorial_id" bigint NOT NULL REFERENCES cms.rol_editorial(id) ON DELETE RESTRICT,
            "requiere_motivo" boolean NOT NULL DEFAULT false,
            "es_publicacion" boolean NOT NULL DEFAULT false,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("estado_origen_id", "estado_destino_id", "rol_editorial_id")
        );

        CREATE TABLE cms.permiso_seccion (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "usuario_id" bigint NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
            "pagina_raiz_id" bigint NOT NULL REFERENCES cms.pagina(id) ON DELETE CASCADE,
            "rol_editorial_id" bigint NOT NULL REFERENCES cms.rol_editorial(id) ON DELETE RESTRICT,
            "otorgado_en" timestamptz NOT NULL DEFAULT now(),
            "otorgado_por" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            UNIQUE ("usuario_id", "pagina_raiz_id", "rol_editorial_id")
        );

        CREATE TABLE cms.auditoria_cambio (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "tabla_afectada" varchar(120) NOT NULL,
            "registro_id" bigint NOT NULL,
            "operacion" varchar(10) NOT NULL CHECK (operacion in ('INSERT','UPDATE','DELETE')),
            "datos_antes" jsonb,
            "datos_despues" jsonb,
            "usuario_id" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "ip" inet,
            "user_agent" text,
            "ocurrido_en" timestamptz NOT NULL DEFAULT now()
        );

        -- Índices
        CREATE INDEX IF NOT EXISTS ix_cms_transicion_estado_estado_origen_id ON cms.transicion_estado ("estado_origen_id");
        CREATE INDEX IF NOT EXISTS ix_cms_transicion_estado_estado_destino_id ON cms.transicion_estado ("estado_destino_id");
        CREATE INDEX IF NOT EXISTS ix_cms_transicion_estado_rol_editorial_id ON cms.transicion_estado ("rol_editorial_id");
        CREATE INDEX IF NOT EXISTS ix_cms_auditoria_cambio_usuario_id ON cms.auditoria_cambio ("usuario_id");
        CREATE INDEX IF NOT EXISTS ix_cms_permiso_seccion_usuario_id ON cms.permiso_seccion ("usuario_id");
        CREATE INDEX IF NOT EXISTS ix_cms_permiso_seccion_pagina_raiz_id ON cms.permiso_seccion ("pagina_raiz_id");
        CREATE INDEX IF NOT EXISTS ix_cms_permiso_seccion_rol_editorial_id ON cms.permiso_seccion ("rol_editorial_id");
        CREATE INDEX IF NOT EXISTS ix_cms_permiso_seccion_otorgado_por ON cms.permiso_seccion ("otorgado_por");
        CREATE INDEX ix_cms_auditoria_tabla ON cms.auditoria_cambio (tabla_afectada, registro_id);
        CREATE INDEX ix_cms_auditoria_fecha ON cms.auditoria_cambio (ocurrido_en);

        -- Disparadores
        CREATE TRIGGER trg_cms_auditoria_no_mutar BEFORE UPDATE OR DELETE ON cms.auditoria_cambio FOR EACH ROW EXECUTE FUNCTION public.solo_insercion();
        CREATE TRIGGER trg_cms_auditoria_no_truncar BEFORE TRUNCATE ON cms.auditoria_cambio FOR EACH STATEMENT EXECUTE FUNCTION public.solo_insercion();

        -- Siembra de catálogos
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, false, false FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'borrador' AND d.codigo = 'en_revision' AND r.codigo = 'editor' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, false, false FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'en_revision' AND d.codigo = 'borrador' AND r.codigo = 'revisor' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, false, false FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'en_revision' AND d.codigo = 'aprobado' AND r.codigo = 'revisor' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, false, true FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'aprobado' AND d.codigo = 'publicado' AND r.codigo = 'aprobador' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, false, true FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'aprobado' AND d.codigo = 'programado' AND r.codigo = 'aprobador' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, false, true FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'programado' AND d.codigo = 'publicado' AND r.codigo = 'aprobador' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, false, false FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'programado' AND d.codigo = 'aprobado' AND r.codigo = 'aprobador' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, true, false FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'publicado' AND d.codigo = 'retirado' AND r.codigo = 'aprobador' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, true, false FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'publicado' AND d.codigo = 'archivado' AND r.codigo = 'administrador_contenido' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, true, false FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'retirado' AND d.codigo = 'archivado' AND r.codigo = 'administrador_contenido' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, true, false FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'retirado' AND d.codigo = 'aprobado' AND r.codigo = 'aprobador' ON CONFLICT DO NOTHING;
        INSERT INTO cms.transicion_estado (estado_origen_id, estado_destino_id, rol_editorial_id, requiere_motivo, es_publicacion) SELECT o.id, d.id, r.id, true, false FROM cms.estado_contenido o, cms.estado_contenido d, cms.rol_editorial r WHERE o.codigo = 'borrador' AND d.codigo = 'archivado' AND r.codigo = 'administrador_contenido' ON CONFLICT DO NOTHING;

        -- Comentarios de trazabilidad
        COMMENT ON TABLE cms.transicion_estado IS 'Transición permitida entre estados editoriales. | Fuente: Res.1519/2020 art. 5; Anexo 2 §2.4.1; Res.1519/2020 Anexo 3 num. 24';
        COMMENT ON COLUMN cms.transicion_estado."estado_origen_id" IS 'Columna estado_origen_id de cms.transicion_estado.';
        COMMENT ON COLUMN cms.transicion_estado."estado_destino_id" IS 'Columna estado_destino_id de cms.transicion_estado.';
        COMMENT ON COLUMN cms.transicion_estado."rol_editorial_id" IS 'Columna rol_editorial_id de cms.transicion_estado.';
        COMMENT ON COLUMN cms.transicion_estado."requiere_motivo" IS 'Columna requiere_motivo de cms.transicion_estado.';
        COMMENT ON COLUMN cms.transicion_estado."es_publicacion" IS 'Columna es_publicacion de cms.transicion_estado.';
        COMMENT ON COLUMN cms.transicion_estado."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.transicion_estado."created_at" IS 'Fecha de creación del registro de enlace.';
        COMMENT ON TABLE cms.auditoria_cambio IS 'Bitácora inmutable de cambios del CMS (solo inserción). | Fuente: Res.1519/2020 Anexo 3 num. 13; Acuerdo AGN 001/2024 art. 3.1.4';
        COMMENT ON COLUMN cms.auditoria_cambio."tabla_afectada" IS 'Columna tabla_afectada de cms.auditoria_cambio.';
        COMMENT ON COLUMN cms.auditoria_cambio."registro_id" IS 'Columna registro_id de cms.auditoria_cambio.';
        COMMENT ON COLUMN cms.auditoria_cambio."operacion" IS 'Columna operacion de cms.auditoria_cambio.';
        COMMENT ON COLUMN cms.auditoria_cambio."datos_antes" IS 'Columna datos_antes de cms.auditoria_cambio.';
        COMMENT ON COLUMN cms.auditoria_cambio."datos_despues" IS 'Columna datos_despues de cms.auditoria_cambio.';
        COMMENT ON COLUMN cms.auditoria_cambio."usuario_id" IS 'Columna usuario_id de cms.auditoria_cambio.';
        COMMENT ON COLUMN cms.auditoria_cambio."ip" IS 'Columna ip de cms.auditoria_cambio.';
        COMMENT ON COLUMN cms.auditoria_cambio."user_agent" IS 'Columna user_agent de cms.auditoria_cambio.';
        COMMENT ON COLUMN cms.auditoria_cambio."ocurrido_en" IS 'Columna ocurrido_en de cms.auditoria_cambio.';
        COMMENT ON COLUMN cms.auditoria_cambio."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON TABLE cms.permiso_seccion IS 'Permiso editorial de un usuario sobre una sección del árbol. | Fuente: Res.1519/2020 Anexo 3 num. 24, 26 (mínimo privilegio y no escalamiento)';
        COMMENT ON COLUMN cms.permiso_seccion."usuario_id" IS 'Columna usuario_id de cms.permiso_seccion.';
        COMMENT ON COLUMN cms.permiso_seccion."pagina_raiz_id" IS 'Columna pagina_raiz_id de cms.permiso_seccion.';
        COMMENT ON COLUMN cms.permiso_seccion."rol_editorial_id" IS 'Columna rol_editorial_id de cms.permiso_seccion.';
        COMMENT ON COLUMN cms.permiso_seccion."otorgado_en" IS 'Columna otorgado_en de cms.permiso_seccion.';
        COMMENT ON COLUMN cms.permiso_seccion."otorgado_por" IS 'Columna otorgado_por de cms.permiso_seccion.';
        COMMENT ON COLUMN cms.permiso_seccion."id" IS 'Identificador interno (bigint identity).';
        COMMENT ON COLUMN cms.permiso_seccion."created_at" IS 'Fecha de creación del registro de enlace.';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DROP TABLE IF EXISTS cms.auditoria_cambio CASCADE;
        DROP TABLE IF EXISTS cms.permiso_seccion CASCADE;
        DROP TABLE IF EXISTS cms.transicion_estado CASCADE;
        SQL);
    }
};
