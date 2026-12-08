<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Auditoría de Mediateca, A-3 · Las variantes responsivas de un medio se leen por una vista pública.
 *
 * Igual que el resto de lo público, las variantes se leen por una vista y no por la tabla: `cms.v_medio_variante_publica` aplica la misma
 * condición que `cms.v_medio_publico` (público y no retirado), así que un medio privado o retirado no tiene variantes visibles. No se apoya
 * en esa vista a propósito: otras migraciones la borran y la recrean sin `CASCADE`, y una vista dependiente se lo impediría. Solo agrega
 * una vista; no cambia datos.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE VIEW cms.v_medio_variante_publica WITH (security_barrier = true) AS
        SELECT m.uuid AS medio_uuid, m.ancho_px AS ancho_original, mv.sufijo, mv.ancho_px, mv.alto_px, mv.formato, mv.bytes,
               mv.ruta, fm.disk AS disco
          FROM cms.medio m
          JOIN cms.medio_variante mv ON mv.medio_id = m.id
          JOIN public.file_media fm ON fm.uuid = m.file_media_uuid
         WHERE m.es_publico AND m.retirado_en IS NULL;

        DO $$
        BEGIN
            IF EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'sede_lectura') THEN
                GRANT SELECT ON cms.v_medio_variante_publica TO sede_lectura;
            END IF;
        END $$;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS cms.v_medio_variante_publica;');
    }
};
