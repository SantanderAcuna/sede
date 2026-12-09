<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Roles de la base de datos (Fase 0A, decisión D-0.1).
 *
 *  - `sede`          dueño de todo; sólo corre migraciones (desde el despliegue).
 *  - `sede_app`      DML y secuencias. Sin DDL, sin TRUNCATE. Aplicación, Horizon, planificador.
 *                    `audit_log` es de solo inserción: allí sólo INSERT y SELECT (0D, D6).
 *                    Trae límites de tiempo por omisión (0D, D7): ver `database.limites`.
 *  - `sede_lectura`  SELECT. Copia de seguridad y reportes.
 *
 * Idempotente: los roles son del CLÚSTER, no de la base. Se invoca desde la migración
 * (primera vez) y desde `bd:sincronizar-roles` (cada despliegue y al ROTAR una clave:
 * una migración ya corrida no se vuelve a ejecutar, así que no sirve para rotar).
 *
 * Las claves vienen de `database.roles.*`. Sólo en el entorno `testing` hay valores por
 * defecto; en cualquier otro, una clave ausente es un error y no se toca nada.
 *
 * Operación: `CREATE/ALTER ROLE … PASSWORD` envía la clave al servidor en texto; con
 * `log_statement` en `ddl`/`all` queda en el registro de PostgreSQL.
 */
final class RolesBaseDeDatos
{
    private const ATRIBUTOS = 'LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS';

    /**
     * Esquema → vistas de publicación que el rol de lectura sí puede leer. Todo lo demás del esquema queda cerrado.
     *
     * @var array<string, list<string>>
     */
    private const VISTAS_PUBLICAS = [
        'per' => ['v_servidor_publico', 'v_hoja_vida_publica'],
        'doc' => ['v_documento_publico'],
        'acc' => ['v_criterio_estado_publico', 'v_certificado_vigente'],
        'cms' => [
            'v_pagina_publicada', 'v_mapa_sitio', 'v_menu_publicado', 'v_pie_publicado', 'v_entidad_publicada',
            'v_bloques_publicados', 'v_contenido_publicado', 'v_noticias_publicadas', 'v_medio_publico',
            'v_ruta_publica', 'v_avisos_vigentes', 'v_redirecciones_activas', 'v_medio_variante_publica', 'v_ruta_retirada',
        ],
    ];

    public static function aplicar(?string $conexion = null): void
    {
        $bd = DB::connection($conexion);

        if ($bd->getDriverName() !== 'pgsql') {
            return;
        }

        $claves = [
            'sede_app' => self::clave('app_password', 'prueba-app'),
            'sede_lectura' => self::clave('lectura_password', 'prueba-lectura'),
        ];

        foreach ($claves as $rol => $clave) {
            self::fijarRol($bd, $rol, $clave);
        }

        $bd->unprepared(<<<'SQL'
        DO $$
        BEGIN
            EXECUTE format('REVOKE CONNECT, TEMPORARY ON DATABASE %I FROM PUBLIC', current_database());
            EXECUTE format('GRANT CONNECT ON DATABASE %I TO sede_app, sede_lectura', current_database());
        END $$;
        SQL);

        $bd->unprepared(<<<'SQL'
        REVOKE CREATE ON SCHEMA public FROM PUBLIC;
        GRANT USAGE ON SCHEMA public TO sede_app, sede_lectura;

        GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO sede_app;
        GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO sede_app;
        GRANT SELECT ON ALL TABLES IN SCHEMA public TO sede_lectura;
        GRANT SELECT ON ALL SEQUENCES IN SCHEMA public TO sede_lectura;

        -- Lo que cree después el rol que migra hereda los mismos permisos.
        ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO sede_app;
        ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT USAGE, SELECT ON SEQUENCES TO sede_app;
        ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT ON TABLES TO sede_lectura;
        ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT ON SEQUENCES TO sede_lectura;
        SQL);

        // Esquemas de la arquitectura D-10 (`ent`, `ref`, y los que lleguen): los roles de la
        // aplicación necesitan USAGE y DML. Se descubre el catálogo, así que un esquema nuevo
        // queda cubierto en el siguiente despliegue sin tocar este código.
        $bd->unprepared(<<<'SQL'
        DO $$
        DECLARE
            esquema text;
        BEGIN
            FOR esquema IN
                SELECT nspname FROM pg_namespace
                WHERE nspname NOT IN ('public', 'pg_catalog', 'information_schema')
                  AND nspname NOT LIKE 'pg\_%'
            LOOP
                EXECUTE format('GRANT USAGE ON SCHEMA %I TO sede_app, sede_lectura', esquema);
                EXECUTE format('GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA %I TO sede_app', esquema);
                EXECUTE format('GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA %I TO sede_app', esquema);
                EXECUTE format('GRANT SELECT ON ALL TABLES IN SCHEMA %I TO sede_lectura', esquema);
                EXECUTE format('GRANT SELECT ON ALL SEQUENCES IN SCHEMA %I TO sede_lectura', esquema);
                EXECUTE format('ALTER DEFAULT PRIVILEGES IN SCHEMA %I GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO sede_app', esquema);
                EXECUTE format('ALTER DEFAULT PRIVILEGES IN SCHEMA %I GRANT USAGE, SELECT ON SEQUENCES TO sede_app', esquema);
                EXECUTE format('ALTER DEFAULT PRIVILEGES IN SCHEMA %I GRANT SELECT ON TABLES TO sede_lectura', esquema);
                EXECUTE format('ALTER DEFAULT PRIVILEGES IN SCHEMA %I GRANT SELECT ON SEQUENCES TO sede_lectura', esquema);
            END LOOP;
        END $$;
        SQL);

        // El bucle anterior concede SELECT sobre todas las tablas de todos los esquemas; los
        // esquemas con datos personales o borradores se cierran aquí. Va en `aplicar()` porque el
        // bucle corre en cada despliegue y volvería a abrirlos.
        self::cerrarEsquemasConVistasPublicas($bd);

        // La bitácora es de solo inserción (0D, D6). Va AQUÍ y no en una migración porque el
        // `GRANT … ON ALL TABLES` de arriba corre en cada despliegue y la volvería a abrir.
        $bd->unprepared(<<<'SQL'
        DO $$
        BEGIN
            IF to_regclass('public.audit_log') IS NOT NULL THEN
                REVOKE UPDATE, DELETE, TRUNCATE ON public.audit_log FROM sede_app;
            END IF;
        END $$;
        SQL);

        self::restringirPqrsd($bd);
        self::fijarLimites($bd);
    }

    /**
     * Cierra al rol de lectura los esquemas con datos personales o contenido en edición.
     *
     * - `per`: documento, PEP y demás datos personales (F3).
     * - `doc`: documentos de transparencia, con borradores y retirados (F9).
     * - `cms`: contenido editorial en cualquier estado; el sitio público lee solo las vistas de
     *   publicación (ADR-005). `cms.v_sitios_publicados` es de uso interno y no se concede.
     *
     * El bucle de `aplicar()` concede SELECT sobre todas las tablas y también lo deja como privilegio por
     * omisión de las tablas futuras; aquí se revierte ambas cosas y se vuelven a conceder solo las vistas
     * que existen, así que corre en cada despliegue y también deja cerrada una tabla nueva del esquema.
     */
    private static function cerrarEsquemasConVistasPublicas(Connection $bd): void
    {
        foreach (self::VISTAS_PUBLICAS as $esquema => $vistas) {
            $lista = implode(', ', array_map(static fn (string $vista): string => "'{$esquema}.{$vista}'", $vistas));
            $bd->unprepared(<<<SQL
            DO \$\$
            DECLARE
                vista text;
            BEGIN
                IF to_regnamespace('{$esquema}') IS NOT NULL THEN
                    REVOKE ALL ON ALL TABLES IN SCHEMA {$esquema} FROM sede_lectura;
                    ALTER DEFAULT PRIVILEGES IN SCHEMA {$esquema} REVOKE SELECT ON TABLES FROM sede_lectura;
                    FOREACH vista IN ARRAY ARRAY[{$lista}] LOOP
                        IF to_regclass(vista) IS NOT NULL THEN
                            EXECUTE format('GRANT SELECT ON %s TO sede_lectura', vista);
                        END IF;
                    END LOOP;
                END IF;
            END \$\$;
            SQL);
        }
    }

    /**
     * Privilegios de las solicitudes ciudadanas (PQRSD), más estrechos que los del resto de esquemas.
     *
     * Las solicitudes se conservan por ley y llevan datos personales (Ley 1581/2012): la aplicación
     * no borra ni vacía tablas, y el rol de reportes ve el estado de cada solicitud, nunca a la
     * persona. Las columnas que `sede_lectura` puede leer van en lista blanca: una columna nueva no
     * queda expuesta por omisión. Va aquí, y no solo en la migración, porque el `GRANT … ON ALL
     * TABLES` de `aplicar()` corre en cada despliegue y la volvería a abrir.
     *
     * @param  Connection  $bd  Conexión del dueño del esquema; si `pqrsd` aún no existe, no hace nada.
     */
    public static function restringirPqrsd(Connection $bd): void
    {
        $bd->unprepared(<<<'SQL'
        DO $$
        BEGIN
            IF to_regclass('pqrsd.solicitud') IS NULL
               OR NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_lectura') THEN
                RETURN;
            END IF;
            REVOKE DELETE, TRUNCATE ON ALL TABLES IN SCHEMA pqrsd FROM sede_app;
            ALTER DEFAULT PRIVILEGES IN SCHEMA pqrsd REVOKE DELETE, TRUNCATE ON TABLES FROM sede_app;

            REVOKE SELECT ON pqrsd.solicitud, pqrsd.anexo FROM sede_lectura;
            GRANT SELECT (id, uuid, radicado_anio, radicado_consecutivo, tipo, estado, es_anonima,
                          tipo_persona, canal_respuesta, dependencia_id, anexos_count,
                          aceptacion_condiciones_en, created_at, updated_at)
                ON pqrsd.solicitud TO sede_lectura;
            GRANT SELECT (id, solicitud_id, mime, tamano_bytes, created_at, updated_at)
                ON pqrsd.anexo TO sede_lectura;
        END $$;
        SQL);
    }

    /**
     * Límites de tiempo de `sede_app` (0D, D7), como valor por omisión del rol EN ESTA BASE.
     *
     * `IN DATABASE`: los roles son del clúster y sin eso otra base del mismo servidor heredaría los
     * límites de la sede. Va aquí y no en una migración por lo mismo que la bitácora: `aplicar()` corre
     * en cada despliegue y deja el valor vigente aunque alguien lo haya cambiado a mano. Sólo afecta a
     * las sesiones NUEVAS: las ya abiertas (Horizon, el planificador) los toman al reiniciarse.
     */
    private static function fijarLimites(Connection $bd): void
    {
        $limites = config('database.limites.web');

        if (! is_array($limites)) {
            return;
        }

        // Lista cerrada en código: el nombre del parámetro nunca viene de fuera.
        foreach (['statement_timeout', 'lock_timeout', 'idle_in_transaction_session_timeout'] as $parametro) {
            $milisegundos = max(0, (int) ($limites[$parametro] ?? 0));

            // `format` cita el identificador (%I) y el literal (%L) en el servidor, como en `fijarRol`.
            $sql = $bd->scalar(
                "select format('ALTER ROLE sede_app IN DATABASE %I SET %s = %L', current_database(), ?::text, ?::text)",
                [$parametro, $milisegundos.'ms'],
            );
            $bd->statement((string) $sql);
        }
    }

    private static function fijarRol(Connection $bd, string $rol, string $clave): void
    {
        $existe = (bool) $bd->scalar('select 1 from pg_roles where rolname = ?', [$rol]);
        $verbo = $existe ? 'ALTER ROLE %I WITH' : 'CREATE ROLE %I WITH';

        // `format` del servidor cita identificador (%I) y literal (%L): sin concatenar a mano.
        $sql = $bd->scalar(
            "select format('$verbo PASSWORD %L ".self::ATRIBUTOS."', ?::text, ?::text)",
            [$rol, $clave],
        );
        // El SQL lo cita el propio servidor (`format` con %I/%L); no hay concatenación de entrada.
        // @phpstan-ignore argument.type
        $bd->unprepared((string) $sql);
    }

    private static function clave(string $nombre, string $porDefectoEnPruebas): string
    {
        $valor = config("database.roles.$nombre");

        if (is_string($valor) && $valor !== '') {
            return $valor;
        }

        if (app()->environment('testing')) {
            return $porDefectoEnPruebas;
        }

        throw new RuntimeException(
            'Falta database.roles.'.$nombre.' (variable DB_'.strtoupper(substr($nombre, 0, -9)).'_PASSWORD). '
            .'Sin ella no se puede crear el rol de base de datos.'
        );
    }
}
