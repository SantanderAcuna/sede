<?php

declare(strict_types=1);

namespace Database\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alinea la secuencia de `ent.entidad` con los ids existentes.
 *
 * La primera siembra creó la raíz con id 1 explícito, así que la secuencia quedó
 * en 1 y el siguiente alta del panel chocaba con la clave primaria. El dueño de
 * la base (el rol que migra) sí puede llamar a `setval`; se hace aquí y una sola
 * vez, en lugar de darle a la aplicación permiso para escribir secuencias.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql' || ! Schema::hasTable('ent.entidad')) {
            return;
        }

        DB::statement("SELECT setval(pg_get_serial_sequence('ent.entidad', 'id'), (SELECT COALESCE(MAX(id), 1) FROM ent.entidad))");
    }

    public function down(): void
    {
        // No se revierte: alinear la secuencia no deja un estado que deshacer.
    }
};
