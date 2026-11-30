<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * T12 (Fase 1): destinos normalizados para el contenido que hoy vive en JSON
 * dentro de `ent.entidad`.
 *
 * - `ent.red_social`: cuentas de la entidad por red del catálogo `ref.redes_sociales`.
 * - `ent.dato_por_confirmar`: campos institucionales pendientes de ratificación,
 *   con su fecha de confirmación.
 *
 * Las columnas JSON se conservan hasta que el contenido migre a F4/F7; esta
 * migración solo crea el destino y el comando `sede:f1-consolidar` copia los datos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ent.red_social', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entidad_id')->constrained('ent.entidad')->cascadeOnDelete();
            $table->index('entidad_id');
            $table->foreignId('red_social_id')->constrained('ref.redes_sociales')->restrictOnDelete();
            $table->index('red_social_id');
            $table->string('url', 500);
            $table->timestampsTz();
        });

        Schema::table('ent.red_social', function (Blueprint $table): void {
            $table->unique(['entidad_id', 'red_social_id']);
        });

        Schema::create('ent.dato_por_confirmar', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('entidad_id')->constrained('ent.entidad')->cascadeOnDelete();
            $table->index('entidad_id');
            $table->string('campo', 200);
            $table->timestampTz('confirmado_en')->nullable();
            $table->timestampsTz();
        });

        Schema::table('ent.dato_por_confirmar', function (Blueprint $table): void {
            $table->unique(['entidad_id', 'campo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ent.dato_por_confirmar');
        Schema::dropIfExists('ent.red_social');
    }
};
