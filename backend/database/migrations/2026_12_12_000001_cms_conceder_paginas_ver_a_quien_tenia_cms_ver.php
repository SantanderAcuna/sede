<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Quien tenía `cms.ver` recibe `paginas.ver` (F7.5b).
 *
 * La ruta `/cms` del panel pasó a `/contenido/paginas`, que exige `paginas.ver`, el mismo permiso que pide la API de
 * páginas. Sin esta concesión, un rol (o una persona) que tenía `cms.ver` y no `paginas.ver` perdería la pantalla al
 * desplegar. Solo se suma: no se quita ningún permiso ni se toca a quien no tenía `cms.ver`. Si el catálogo no tiene
 * `cms.ver` (una base nueva) no hace nada, y se puede repetir sin duplicar filas.
 *
 * Crea el permiso `paginas.ver` si todavía no existe, porque el despliegue migra antes de sembrar los permisos.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        INSERT INTO permissions (name, guard_name, created_at, updated_at)
        SELECT 'paginas.ver', guard_name, now(), now() FROM permissions WHERE name = 'cms.ver'
        ON CONFLICT (name, guard_name) DO NOTHING;

        INSERT INTO role_has_permissions (permission_id, role_id)
        SELECT nuevo.id, rhp.role_id
          FROM role_has_permissions rhp
          JOIN permissions viejo ON viejo.id = rhp.permission_id AND viejo.name = 'cms.ver'
          JOIN permissions nuevo ON nuevo.name = 'paginas.ver' AND nuevo.guard_name = viejo.guard_name
        ON CONFLICT DO NOTHING;

        INSERT INTO model_has_permissions (permission_id, model_type, model_id)
        SELECT nuevo.id, mhp.model_type, mhp.model_id
          FROM model_has_permissions mhp
          JOIN permissions viejo ON viejo.id = mhp.permission_id AND viejo.name = 'cms.ver'
          JOIN permissions nuevo ON nuevo.name = 'paginas.ver' AND nuevo.guard_name = viejo.guard_name
        ON CONFLICT DO NOTHING;
        SQL);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * No se deshace: no se puede distinguir lo concedido aquí de un `paginas.ver` que alguien ya tenía, y quitarlo
     * podría dejar a una persona sin una pantalla que le corresponde. Es una concesión de permisos, no un cambio de forma.
     */
    public function down(): void
    {
        // Intencionalmente vacío.
    }
};
