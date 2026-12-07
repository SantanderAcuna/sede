<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrige en las bases ya sembradas lo que la siembra publicó mal: el buzón con nombre de una
 * persona (INRED) y la línea 605 435 1719 repetida como teléfono de cada dependencia (decisión
 * D8: sin línea propia atiende el conmutador). Solo toca valores idénticos a los sembrados.
 *
 * El `down` no hace nada: restaurar esos datos volvería a publicar un correo personal.
 */
return new class extends Migration
{
    private const BUZON_PERSONAL = 'hideraldo.espinosa@santamarta.gov.co';

    private const BUZON_INSTITUCIONAL = 'atencionalciudadano@inredsantamarta.gov.co';

    private const LINEA_REPETIDA = '605 435 1719';

    public function up(): void
    {
        DB::table('ent.dependencia')->where('correo', self::BUZON_PERSONAL)->update(['correo' => self::BUZON_INSTITUCIONAL]);
        DB::table('ent.entidad')->where('correo_atencion', self::BUZON_PERSONAL)->update(['correo_atencion' => self::BUZON_INSTITUCIONAL]);
        DB::table('ent.contacto')->where('valor', self::BUZON_PERSONAL)->update(['valor' => self::BUZON_INSTITUCIONAL]);
        DB::table('ent.contacto')
            ->whereNotNull('dependencia_id')
            ->where('canal', 'dependencia')
            ->where('valor', self::LINEA_REPETIDA)
            ->whereNull('retirado_en')
            ->update(['retirado_en' => now(), 'motivo_retiro' => 'Sin línea propia: atiende el conmutador.']);
    }

    public function down(): void {}
};
