<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Auditoría de Mediateca, A-1 · Una imagen puede declararse decorativa.
 *
 * Una imagen necesita texto alternativo, salvo que sea decorativa (WCAG 1.1.1): en ese caso el texto alternativo va vacío a
 * propósito y el lector de pantalla la ignora. Hasta ahora «sin texto alternativo» y «decorativa» eran indistinguibles.
 * `es_decorativo` separa las dos cosas.
 *
 * Solo agrega una columna con valor por omisión `false`: las fichas que ya existen no cambian, y las imágenes antiguas sin
 * texto alternativo se quedan como están (el panel las marca «Sin texto alternativo»). La regla se aplica al crear y al editar.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
        ALTER TABLE cms.medio ADD COLUMN IF NOT EXISTS es_decorativo boolean NOT NULL DEFAULT false;
        COMMENT ON COLUMN cms.medio.es_decorativo IS 'La imagen es decorativa: su texto alternativo va vacío a propósito (WCAG 1.1.1). Si es true, alt_defecto es NULL.';
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('ALTER TABLE cms.medio DROP COLUMN IF EXISTS es_decorativo;');
    }
};
