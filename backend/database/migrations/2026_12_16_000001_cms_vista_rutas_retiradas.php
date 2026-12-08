<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.8 · Direcciones que fueron públicas y ya no lo son.
 *
 * La lectura pública solo consulta vistas (ADR-005) y necesitaba distinguir un retiro (410) de «no se encontró nada» (404):
 * el sitio descarta su copia de respaldo solo ante lo primero (ADR 0009). Una dirección que nunca se publicó no aparece,
 * así que la vista no revela borradores.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE VIEW cms.v_ruta_retirada AS
        SELECT r.sitio_id, i.codigo AS idioma, r.slug
          FROM cms.pagina_ruta r
          JOIN cms.idioma i ON i.id = r.idioma_id
         WHERE EXISTS (SELECT 1 FROM cms.pagina_version v
                        WHERE v.pagina_id = r.pagina_id AND v.idioma_id = r.idioma_id AND v.publicada_en IS NOT NULL)
           AND NOT EXISTS (SELECT 1 FROM cms.v_pagina_publicada p
                            WHERE p.pagina_id = r.pagina_id AND p.idioma_id = r.idioma_id);

        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_lectura') THEN
                GRANT SELECT ON cms.v_ruta_retirada TO sede_lectura;
            END IF;
        END $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS cms.v_ruta_retirada;');
    }
};
