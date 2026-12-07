<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Fase 1: marca como raíz la fila institucional existente (id = 1).
 *
 * No inventa datos: misión, visión y contactos se cargan desde el contenido oficial
 * (www.santamarta.gov.co) o desde el panel. Aquí solo se garantiza la raíz.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('UPDATE ent.entidad SET entidad_padre_id = NULL WHERE id = 1');
    }

    public function down(): void
    {
        // La raíz sigue siendo válida sin esta migración.
    }
};
