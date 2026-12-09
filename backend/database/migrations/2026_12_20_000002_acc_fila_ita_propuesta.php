<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * F7.8 · Propuesta de cruce entre los criterios del Anexo 1 y las filas 6 a 14 de la matriz ITA.
 *
 * La matriz no trae ese cruce. Esta es una **propuesta propia**, hecha comparando el texto de cada fila (a-i) con el de cada
 * criterio, y está pendiente de confirmar con quien lleva la matriz. Solo se llenan los criterios que encajan con claridad;
 * quedan vacíos CC6, CC18, CC22, CC27, CC30 y CC31, y la fila 14 (documentos), que no corresponde a ningún criterio.
 */
return new class extends Migration
{
    /** @var array<int, list<string>> Fila de la matriz → criterios que se proponen para ella. */
    private const PROPUESTA = [
        6 => ['CC1'],
        7 => ['CC2', 'CC3'],
        8 => ['CC4', 'CC5', 'CC29'],
        9 => ['CC7', 'CC8', 'CC9', 'CC10', 'CC11', 'CC12', 'CC13', 'CC14'],
        10 => ['CC15', 'CC24', 'CC25', 'CC28'],
        11 => ['CC16', 'CC17', 'CC32'],
        12 => ['CC19', 'CC20', 'CC21'],
        13 => ['CC23', 'CC26'],
    ];

    public function up(): void
    {
        foreach (self::PROPUESTA as $fila => $codigos) {
            DB::table('acc.criterio')->whereIn('codigo', $codigos)->update(['fila_ita' => $fila]);
        }
        DB::statement("COMMENT ON COLUMN acc.criterio.fila_ita IS 'Fila de la matriz ITA (6-14). PROPUESTA propia, pendiente de confirmar: la matriz no trae este cruce.'");
    }

    public function down(): void
    {
        DB::table('acc.criterio')->whereNotNull('fila_ita')->update(['fila_ita' => null]);
        DB::statement('COMMENT ON COLUMN acc.criterio.fila_ita IS NULL');
    }
};
