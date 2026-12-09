<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.8 · Bloque de criterios de accesibilidad.
 *
 * No tiene tabla de contenido: el sitio lo llena con la evaluación que publica `GET /accesibilidad/evaluacion`, así que la
 * página nunca repite datos que puedan quedar desactualizados.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('cms.tipo_bloque')->insertOrIgnore(['codigo' => 'criterios_accesibilidad', 'nombre' => 'Criterios de accesibilidad', 'orden' => 15]);
    }

    /** Falla si quedan bloques de este tipo: borrarlos en silencio perdería contenido publicado. */
    public function down(): void
    {
        DB::table('cms.tipo_bloque')->where('codigo', 'criterios_accesibilidad')->delete();
    }
};
