<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.8 · Bloque de contactos de la entidad.
 *
 * No tiene tabla de contenido: el sitio lo llena con los contactos que publica la entidad, así que no hay copias que
 * desactualizar.
 *
 * De paso deja pendiente de revisión jurídica el fundamento del tipo de página `accesibilidad`: las dos normas que citaba
 * (Decreto 1081/2015 art. 2.1.1.2.1.4 y Res. 1519/2020 Anexo 2 §2.4) no mencionan una declaración de accesibilidad.
 */
return new class extends Migration
{
    private const FUENTE_ANTERIOR = 'Decreto 1081/2015 art. 2.1.1.2.1.4; Res.1519/2020 Anexo 2 §2.4';

    private const PENDIENTE = 'Pendiente de revisión jurídica';

    public function up(): void
    {
        DB::table('cms.tipo_bloque')->insertOrIgnore(['codigo' => 'contactos_entidad', 'nombre' => 'Contactos de la entidad', 'orden' => 14]);
        DB::table('cms.tipo_pagina')->where(['codigo' => 'accesibilidad', 'fuente_legal' => self::FUENTE_ANTERIOR])->update(['fuente_legal' => self::PENDIENTE]);
    }

    /** Falla si quedan bloques de este tipo: borrarlos en silencio perdería contenido publicado. */
    public function down(): void
    {
        DB::table('cms.tipo_bloque')->where('codigo', 'contactos_entidad')->delete();
        DB::table('cms.tipo_pagina')->where(['codigo' => 'accesibilidad', 'fuente_legal' => self::PENDIENTE])->update(['fuente_legal' => self::FUENTE_ANTERIOR]);
    }
};
