<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Auditoría de Mediateca, A-2 · Un medio se retira en vez de borrarse.
 *
 * Eliminar un medio borraba su ficha y, si nadie más lo usaba, su archivo: no había vuelta atrás ni rastro de por qué. Ahora se
 * retira, como ya se retiran menús, sedes y contactos: `retirado_en` guarda cuándo y `motivo_retiro` por qué. La ficha y el archivo se
 * conservan y el medio se puede reactivar.
 *
 * Un medio retirado deja de servirse al público: `v_medio_publico` lo excluye, así que su dirección responde 404. Solo agrega dos
 * columnas anulables y una condición a la vista; las fichas existentes quedan activas.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE cms.medio ADD COLUMN IF NOT EXISTS retirado_en timestamptz, ADD COLUMN IF NOT EXISTS motivo_retiro text;
        COMMENT ON COLUMN cms.medio.retirado_en IS 'Cuándo se retiró el medio; NULL si está activo. Un medio retirado no se sirve al público y se puede reactivar.';
        COMMENT ON COLUMN cms.medio.motivo_retiro IS 'Por qué se retiró; obligatorio al retirar.';
        ALTER TABLE cms.medio ADD CONSTRAINT medio_retiro_con_motivo_chk CHECK (retirado_en IS NULL OR length(btrim(motivo_retiro)) > 0);
        CREATE INDEX IF NOT EXISTS ix_cms_medio_retirado_en ON cms.medio (sitio_id, retirado_en);

        CREATE OR REPLACE VIEW cms.v_medio_publico WITH (security_barrier = true) AS
        SELECT m.id, m.uuid, m.sitio_id, tm.codigo AS tipo_codigo, m.nombre, fm.mime_type AS mime, fm.size AS bytes,
               m.ancho_px, m.alto_px, m.alt_defecto, m.credito, m.licencia,
               ci.codigo AS idioma_codigo, fm.hash_sha256,
               fm.path AS clave_almacenamiento, fm.uuid AS archivo_uuid
          FROM cms.medio m
          JOIN public.file_media fm ON fm.uuid = m.file_media_uuid
          JOIN cms.tipo_medio tm ON tm.id = m.tipo_medio_id
          LEFT JOIN cms.idioma ci ON ci.id = m.idioma_id
         WHERE m.es_publico AND m.retirado_en IS NULL;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
        CREATE OR REPLACE VIEW cms.v_medio_publico WITH (security_barrier = true) AS
        SELECT m.id, m.uuid, m.sitio_id, tm.codigo AS tipo_codigo, m.nombre, fm.mime_type AS mime, fm.size AS bytes,
               m.ancho_px, m.alto_px, m.alt_defecto, m.credito, m.licencia,
               ci.codigo AS idioma_codigo, fm.hash_sha256,
               fm.path AS clave_almacenamiento, fm.uuid AS archivo_uuid
          FROM cms.medio m
          JOIN public.file_media fm ON fm.uuid = m.file_media_uuid
          JOIN cms.tipo_medio tm ON tm.id = m.tipo_medio_id
          LEFT JOIN cms.idioma ci ON ci.id = m.idioma_id
         WHERE m.es_publico;
        DROP INDEX IF EXISTS cms.ix_cms_medio_retirado_en;
        ALTER TABLE cms.medio DROP CONSTRAINT IF EXISTS medio_retiro_con_motivo_chk;
        ALTER TABLE cms.medio DROP COLUMN IF EXISTS retirado_en, DROP COLUMN IF EXISTS motivo_retiro;
        SQL);
    }
};
