<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Concede a los roles de base los privilegios sobre los esquemas de la Fase 1.
 *
 * Se ejecuta como dueño (`sede`) y solo si los roles ya existen (la migración de roles
 * corre antes). Es idempotente y se complementa con `RolesBaseDeDatos::aplicar()`, que
 * corre en cada despliegue y descubre los esquemas nuevos.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        DO $$
        DECLARE
            esquema text;
        BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_app') THEN
                RETURN;
            END IF;

            FOREACH esquema IN ARRAY ARRAY['ent', 'ref'] LOOP
                CONTINUE WHEN to_regnamespace(esquema) IS NULL;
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
    }

    public function down(): void
    {
        // Los GRANT no se revierten: el rol dueño puede volver a concederlos en el siguiente despliegue.
    }
};
