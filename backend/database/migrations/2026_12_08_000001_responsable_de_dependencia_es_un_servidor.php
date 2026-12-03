<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * El responsable de una dependencia es un servidor del directorio.
 *
 * - `per.vinculacion.es_responsable`: marca al servidor que dirige la dependencia de su vínculo. Un
 *   índice único parcial deja a lo sumo uno vigente por dependencia, así que la relación «responsable de»
 *   la garantiza la base y no solo la aplicación.
 * - El documento de identidad pasa a ser opcional en `per.persona` (tipo, número cifrado y huella van
 *   juntos o ninguno). El Alcalde, los secretarios y los directivos se cargan desde el portal oficial,
 *   que no publica su cédula, y esa cédula no se inventa; el panel la sigue exigiendo al crear un servidor
 *   nuevo y se puede completar después.
 *
 * El `down` se niega si ya hay personas sin documento: ponerles uno falso o borrarlas perdería datos.
 */
return new class extends Migration
{
    private const CHECK_DOCUMENTO = 'ck_persona_documento_completo';

    private const INDICE_RESPONSABLE = 'vinculacion_responsable_unico';

    public function up(): void
    {
        DB::statement('ALTER TABLE per.persona ALTER COLUMN tipo_documento_id DROP NOT NULL');
        DB::statement('ALTER TABLE per.persona ALTER COLUMN numero_documento_cifrado DROP NOT NULL');
        DB::statement('ALTER TABLE per.persona ALTER COLUMN documento_hash DROP NOT NULL');
        DB::statement(
            'ALTER TABLE per.persona ADD CONSTRAINT '.self::CHECK_DOCUMENTO.' CHECK ('
            .'(tipo_documento_id IS NULL) = (numero_documento_cifrado IS NULL) '
            .'AND (numero_documento_cifrado IS NULL) = (documento_hash IS NULL))',
        );

        DB::statement('ALTER TABLE per.vinculacion ADD COLUMN es_responsable boolean NOT NULL DEFAULT false');
        DB::statement(
            'CREATE UNIQUE INDEX '.self::INDICE_RESPONSABLE.' ON per.vinculacion (dependencia_id) '
            .'WHERE es_responsable AND retirado_en IS NULL',
        );
    }

    public function down(): void
    {
        $sinDocumento = (int) DB::table('per.persona')->whereNull('documento_hash')->count();
        if ($sinDocumento > 0) {
            throw new RuntimeException(
                "No se puede revertir: hay {$sinDocumento} persona(s) sin documento de identidad. "
                .'Complételo o retírelas antes de volver a hacerlo obligatorio.',
            );
        }

        DB::statement('DROP INDEX IF EXISTS per.'.self::INDICE_RESPONSABLE);
        DB::statement('ALTER TABLE per.vinculacion DROP COLUMN es_responsable');

        DB::statement('ALTER TABLE per.persona DROP CONSTRAINT IF EXISTS '.self::CHECK_DOCUMENTO);
        DB::statement('ALTER TABLE per.persona ALTER COLUMN documento_hash SET NOT NULL');
        DB::statement('ALTER TABLE per.persona ALTER COLUMN numero_documento_cifrado SET NOT NULL');
        DB::statement('ALTER TABLE per.persona ALTER COLUMN tipo_documento_id SET NOT NULL');
    }
};
