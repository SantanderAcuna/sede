<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.8 · Evaluación de accesibilidad y certificado del representante legal.
 *
 * Es el DDL del paquete de elicitación (`04_BD_PostgreSQL18`, esquema `acc`) con tres ajustes: `evaluacion` suma `retirado_en`
 * y `motivo_retiro` (hallazgo X-04: lo publicado no se borra, se retira) y una evidencia opcional, y ninguna fila se borra.
 * El sitio lee solo dos vistas (ADR-005): una por criterio con su última evaluación vigente y el certificado vigente.
 * Ninguna lleva a la persona evaluadora (`evaluado_por` es dato personal).
 *
 * Los 32 criterios son los del Anexo 1 de la Res. 1519/2020. `fila_ita` queda vacío: qué fila de la matriz corresponde a cada
 * criterio no está decidido.
 */
return new class extends Migration
{
    private const CRITERIOS = [
        ['CC1', 'Alternativa texto para elementos no textuales'],
        ['CC2', 'Complemento para videos o elementos multimedia'],
        ['CC3', 'Guion para solo video y solo audio'],
        ['CC4', 'Textos e imágenes ampliables y en tamaños adecuados'],
        ['CC5', 'Contraste de color suficiente en textos e imágenes'],
        ['CC6', 'Imágenes alternas al texto cuando sea posible'],
        ['CC7', 'Identificación coherente'],
        ['CC8', 'Todo documento y página organizado en secciones'],
        ['CC9', 'Contenedores como tablas y listas usados correctamente'],
        ['CC10', 'Permitir saltar bloques que se repiten'],
        ['CC11', 'Lenguaje de marcado bien utilizado'],
        ['CC12', 'Permitir encontrar las páginas por múltiples vías'],
        ['CC13', 'Navegación coherente'],
        ['CC14', 'Orden adecuado de los contenidos si es significativo'],
        ['CC15', 'Advertencias bien ubicadas'],
        ['CC16', 'Orden adecuado de los elementos al navegar con tabulación'],
        ['CC17', 'Foco visible al navegar con tabulación'],
        ['CC18', 'No utilizar audio automático'],
        ['CC19', 'Permitir control de eventos temporizados'],
        ['CC20', 'Permitir control de contenidos con movimiento y parpadeo'],
        ['CC21', 'No generar actualización automática de páginas'],
        ['CC22', 'No generar cambios automáticos al recibir el foco o entradas'],
        ['CC23', 'Utilice textos adecuados en títulos, páginas y secciones'],
        ['CC24', 'Utilice nombres e indicaciones claras en campos de formulario'],
        ['CC25', 'Utilice instrucciones expresas y claras'],
        ['CC26', 'Enlaces adecuados'],
        ['CC27', 'Idioma'],
        ['CC28', 'Manejo del error'],
        ['CC29', 'Imágenes de texto'],
        ['CC30', 'Objetos programados'],
        ['CC31', 'Desde una letra hasta un elemento complejo utilizable'],
        ['CC32', 'Manejable por teclado'],
    ];

    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        -- Una sola copia del esquema: migrate:fresh solo limpia public, así que se parte de cero (como `cms`),
        -- salvo que haya datos: lo publicado no se borra.
        DO $$
        BEGIN
            IF to_regclass('acc.evaluacion') IS NOT NULL THEN
                IF EXISTS (SELECT 1 FROM acc.evaluacion) OR EXISTS (SELECT 1 FROM acc.certificado) THEN
                    RAISE EXCEPTION 'acc tiene evaluaciones o certificados publicados: no se borran (Res. 1519/2020 art. 5)'
                        USING ERRCODE = 'restrict_violation';
                END IF;
            END IF;
        END $$;

        DROP SCHEMA IF EXISTS acc CASCADE;
        CREATE SCHEMA acc;

        CREATE TABLE acc.criterio (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "codigo" varchar(8) NOT NULL UNIQUE,
            "nombre" varchar(200) NOT NULL,
            "fila_ita" smallint,
            "es_obligatorio" boolean NOT NULL DEFAULT true,
            "referencia_wcag" varchar(60),
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT
        );

        CREATE TABLE acc.evaluacion (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "criterio_id" bigint NOT NULL REFERENCES acc.criterio(id) ON DELETE RESTRICT,
            "url_evaluada" varchar(1000) NOT NULL,
            "cumple" boolean NOT NULL,
            "nivel_conformidad" varchar(10) CHECK (nivel_conformidad in ('A','AA','AAA','no_cumple')),
            "herramienta" varchar(60),
            "hallazgo" text,
            "evaluado_en" date NOT NULL,
            "evaluado_por" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "evidencia_documento_id" bigint REFERENCES doc.documento(id) ON DELETE RESTRICT,
            "retirado_en" timestamptz,
            "motivo_retiro" text,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            CONSTRAINT ck_acc_evaluacion_retiro CHECK ((retirado_en IS NULL) = (motivo_retiro IS NULL))
        );

        CREATE TABLE acc.certificado (
            "id" bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
            "uuid" uuid NOT NULL DEFAULT uuidv7() UNIQUE,
            "entidad_id" bigint NOT NULL REFERENCES ent.entidad(id) ON DELETE RESTRICT,
            "version" smallint NOT NULL,
            "emisor_nombre" varchar(200) NOT NULL,
            "emisor_cargo" varchar(200) NOT NULL,
            "fecha_emision" date NOT NULL,
            "vigencia_hasta" date,
            "nivel_wcag" varchar(10) NOT NULL CHECK (nivel_wcag in ('A','AA','AAA')),
            "url_certificado" varchar(1000) NOT NULL,
            "porcentaje_cumplimiento" numeric(5,2) CHECK (porcentaje_cumplimiento is null or (porcentaje_cumplimiento >= 0 and porcentaje_cumplimiento <= 100)),
            "documento_id" bigint REFERENCES doc.documento(id) ON DELETE RESTRICT,
            "fecha_publicacion" timestamptz,
            "retirado_en" timestamptz,
            "motivo_retiro" text,
            "created_at" timestamptz NOT NULL DEFAULT now(),
            "updated_at" timestamptz NOT NULL DEFAULT now(),
            "created_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            "updated_by" bigint REFERENCES public.users(id) ON DELETE RESTRICT,
            UNIQUE ("entidad_id", "version")
        );

        CREATE INDEX ix_acc_evaluacion_criterio_id ON acc.evaluacion ("criterio_id", "evaluado_en" DESC);
        CREATE INDEX ix_acc_evaluacion_evidencia ON acc.evaluacion ("evidencia_documento_id");
        CREATE INDEX ix_acc_certificado_documento ON acc.certificado ("documento_id");

        CREATE TRIGGER trg_acc_criterio_upd BEFORE UPDATE ON acc.criterio FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_acc_evaluacion_upd BEFORE UPDATE ON acc.evaluacion FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_acc_evaluacion_nodel BEFORE DELETE ON acc.evaluacion FOR EACH ROW EXECUTE FUNCTION public.bloquear_borrado_publicado();
        CREATE TRIGGER trg_acc_certificado_upd BEFORE UPDATE ON acc.certificado FOR EACH ROW EXECUTE FUNCTION public.set_updated_at();
        CREATE TRIGGER trg_acc_certificado_nodel BEFORE DELETE ON acc.certificado FOR EACH ROW EXECUTE FUNCTION public.bloquear_borrado_publicado();

        COMMENT ON TABLE acc.criterio IS 'Criterio de cumplimiento CC1-CC32 del Anexo 1. | Fuente: Res.1519/2020 Anexo 1';
        COMMENT ON TABLE acc.evaluacion IS 'Resultado de evaluar un criterio sobre una URL; lo retirado se conserva. | Fuente: Res.1519/2020 Anexo 1';
        COMMENT ON TABLE acc.certificado IS 'Certificado de accesibilidad firmado por el representante legal, con auditoría interna (Q11).';

        -- Última evaluación vigente de cada criterio, sin la persona evaluadora ni el hallazgo.
        CREATE VIEW acc.v_criterio_estado_publico AS
        SELECT c.codigo, c.nombre, c.es_obligatorio, c.referencia_wcag, c.fila_ita,
               e.cumple, e.nivel_conformidad, e.evaluado_en, e.url_evaluada, e.herramienta
          FROM acc.criterio c
          LEFT JOIN LATERAL (
                SELECT ev.cumple, ev.nivel_conformidad, ev.evaluado_en, ev.url_evaluada, ev.herramienta
                  FROM acc.evaluacion ev
                 WHERE ev.criterio_id = c.id AND ev.retirado_en IS NULL
                 ORDER BY ev.evaluado_en DESC, ev.id DESC
                 LIMIT 1) e ON true;

        -- El certificado publicado, sin retirar y vigente, de mayor versión.
        CREATE VIEW acc.v_certificado_vigente AS
        SELECT version, emisor_nombre, emisor_cargo, fecha_emision, vigencia_hasta, nivel_wcag, porcentaje_cumplimiento, url_certificado
          FROM acc.certificado
         WHERE fecha_publicacion IS NOT NULL AND retirado_en IS NULL
           AND (vigencia_hasta IS NULL OR vigencia_hasta >= current_date)
         ORDER BY version DESC
         LIMIT 1;

        -- El despliegue (`RolesBaseDeDatos::aplicar`) repite esto y cierra las tablas a `sede_lectura`; aquí queda listo desde la migración.
        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_app') THEN
                GRANT USAGE ON SCHEMA acc TO sede_app;
                GRANT SELECT, INSERT, UPDATE ON ALL TABLES IN SCHEMA acc TO sede_app;
                GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA acc TO sede_app;
            END IF;
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_lectura') THEN
                GRANT USAGE ON SCHEMA acc TO sede_lectura;
                GRANT SELECT ON acc.v_criterio_estado_publico, acc.v_certificado_vigente TO sede_lectura;
            END IF;
        END $$;
        SQL);

        foreach (self::CRITERIOS as [$codigo, $nombre]) {
            DB::table('acc.criterio')->insertOrIgnore(['codigo' => $codigo, 'nombre' => $nombre, 'es_obligatorio' => true]);
        }
    }

    /** Falla si hay evaluaciones o certificados: no se borran en silencio (Res. 1519/2020 art. 5). */
    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        DO $$
        BEGIN
            IF to_regclass('acc.evaluacion') IS NOT NULL THEN
                IF EXISTS (SELECT 1 FROM acc.evaluacion) OR EXISTS (SELECT 1 FROM acc.certificado) THEN
                    RAISE EXCEPTION 'acc tiene evaluaciones o certificados publicados: no se borran (Res. 1519/2020 art. 5)'
                        USING ERRCODE = 'restrict_violation';
                END IF;
            END IF;
        END $$;

        DROP VIEW IF EXISTS acc.v_certificado_vigente;
        DROP VIEW IF EXISTS acc.v_criterio_estado_publico;
        DROP TABLE IF EXISTS acc.certificado;
        DROP TABLE IF EXISTS acc.evaluacion;
        DROP TABLE IF EXISTS acc.criterio;
        DROP SCHEMA IF EXISTS acc;
        SQL);
    }
};
