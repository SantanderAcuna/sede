<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.8 · Fundamento del tipo de página `accesibilidad`.
 *
 * Cita el deber de accesibilidad, verificado en el texto de las normas: el Decreto 1081/2015 art. 2.1.1.2.2.2 (accesibilidad
 * de los medios electrónicos según las directrices de MinTIC) y la Res. 1519/2020 art. 3 y Anexo 1 (WCAG AA desde 2022). Ninguna
 * de las dos exige una «declaración» como tal: la página es la forma de dar cuenta de ese deber.
 */
return new class extends Migration
{
    private const ANTERIOR = 'Pendiente de revisión jurídica';

    private const NUEVA = 'Decreto 1081/2015 art. 2.1.1.2.2.2; Res.1519/2020 art. 3 y Anexo 1';

    public function up(): void
    {
        DB::table('cms.tipo_pagina')->where(['codigo' => 'accesibilidad', 'fuente_legal' => self::ANTERIOR])->update(['fuente_legal' => self::NUEVA]);
    }

    public function down(): void
    {
        DB::table('cms.tipo_pagina')->where(['codigo' => 'accesibilidad', 'fuente_legal' => self::NUEVA])->update(['fuente_legal' => self::ANTERIOR]);
    }
};
