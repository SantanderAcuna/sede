<?php

declare(strict_types=1);

use App\Support\RolesBaseDeDatos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Concede a los roles de base los privilegios sobre el esquema `pqrsd`, sin DELETE para la
 * aplicación y sin columnas personales para el rol de reportes.
 *
 * Misma forma que la de la Fase 1: se ejecuta como dueño, sólo si los roles ya existen, y es
 * idempotente. `RolesBaseDeDatos::aplicar()` corre en cada despliegue y descubre los esquemas
 * nuevos; esta migración deja los privilegios puestos desde el primer despliegue del módulo.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        DO $$
        BEGIN
            IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_app') THEN
                RETURN;
            END IF;

            GRANT USAGE ON SCHEMA pqrsd TO sede_app, sede_lectura;
            GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA pqrsd TO sede_app;
            GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA pqrsd TO sede_app;
            GRANT SELECT ON ALL TABLES IN SCHEMA pqrsd TO sede_lectura;
            GRANT SELECT ON ALL SEQUENCES IN SCHEMA pqrsd TO sede_lectura;
            ALTER DEFAULT PRIVILEGES IN SCHEMA pqrsd GRANT SELECT, INSERT, UPDATE, DELETE ON TABLES TO sede_app;
            ALTER DEFAULT PRIVILEGES IN SCHEMA pqrsd GRANT USAGE, SELECT ON SEQUENCES TO sede_app;
            ALTER DEFAULT PRIVILEGES IN SCHEMA pqrsd GRANT SELECT ON TABLES TO sede_lectura;
            ALTER DEFAULT PRIVILEGES IN SCHEMA pqrsd GRANT SELECT ON SEQUENCES TO sede_lectura;
        END $$;
        SQL);

        // Sin DELETE para la aplicación y sin datos personales para los reportes desde el primer
        // despliegue; `aplicar()` repite esta restricción en cada despliegue posterior.
        RolesBaseDeDatos::restringirPqrsd(DB::connection());
    }

    public function down(): void
    {
        // Los GRANT no se revierten: el rol dueño puede volver a concederlos en el siguiente despliegue.
    }
};
