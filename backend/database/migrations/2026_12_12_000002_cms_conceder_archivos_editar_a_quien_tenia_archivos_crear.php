<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Quien tenía `archivos.crear` recibe `archivos.editar`.
 *
 * Editar la ficha de un medio exigía `archivos.crear`; ahora tiene su propio permiso. Sin esta concesión, quien editaba
 * fichas perdería esa acción al desplegar. Solo se suma: no se quita nada ni se toca a quien no tenía `archivos.crear`,
 * y se puede repetir sin duplicar filas. Crea `archivos.editar` si todavía no existe, porque el despliegue migra antes
 * de sembrar los permisos.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        INSERT INTO permissions (name, guard_name, created_at, updated_at)
        SELECT 'archivos.editar', guard_name, now(), now() FROM permissions WHERE name = 'archivos.crear'
        ON CONFLICT (name, guard_name) DO NOTHING;

        INSERT INTO role_has_permissions (permission_id, role_id)
        SELECT nuevo.id, rhp.role_id
          FROM role_has_permissions rhp
          JOIN permissions viejo ON viejo.id = rhp.permission_id AND viejo.name = 'archivos.crear'
          JOIN permissions nuevo ON nuevo.name = 'archivos.editar' AND nuevo.guard_name = viejo.guard_name
        ON CONFLICT DO NOTHING;

        INSERT INTO model_has_permissions (permission_id, model_type, model_id)
        SELECT nuevo.id, mhp.model_type, mhp.model_id
          FROM model_has_permissions mhp
          JOIN permissions viejo ON viejo.id = mhp.permission_id AND viejo.name = 'archivos.crear'
          JOIN permissions nuevo ON nuevo.name = 'archivos.editar' AND nuevo.guard_name = viejo.guard_name
        ON CONFLICT DO NOTHING;
        SQL);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * No se deshace: no se puede distinguir lo concedido aquí de un `archivos.editar` que alguien ya tenía.
     */
    public function down(): void
    {
        // Intencionalmente vacío.
    }
};
