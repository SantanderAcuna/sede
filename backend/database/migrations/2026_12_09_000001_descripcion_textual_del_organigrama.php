<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Descripción textual del organigrama de procedimientos de cada dependencia.
 *
 * La imagen del organigrama no se puede leer con un lector de pantalla, así que la Entidad redacta
 * aquí su contenido (quién depende de quién, qué procesos agrupa). Es opcional y nace vacía: el texto
 * debe venir de la Entidad, nunca se genera.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ent.dependencia', function (Blueprint $table): void {
            $table->text('organigrama_descripcion')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ent.dependencia', function (Blueprint $table): void {
            $table->dropColumn('organigrama_descripcion');
        });
    }
};
