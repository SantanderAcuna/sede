<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fotos de dependencias y de servidores en la mediateca (`file_media`).
 *
 * `file_media` centraliza todas las cargas del sistema y no tiene dueño polimórfico: quien usa un
 * archivo lo referencia por uuid con ON DELETE RESTRICT, igual que `banners.imagen_uuid`. Aquí
 * entran cuatro referencias, todas opcionales:
 *
 * - `ent.dependencia.imagen_uuid`: imagen o logo propio de la dependencia.
 * - `ent.dependencia.organigrama_uuid`: imagen del organigrama de procedimientos de la dependencia.
 * - `ent.dependencia.responsable_foto_uuid`: foto de quien la dirige (el responsable vive como texto
 *   en la dependencia, no como persona).
 * - `per.persona.foto_uuid`: foto de un servidor público.
 *
 * Sin foto, el sitio muestra el icono de usuario (o el logo de la entidad en una dependencia).
 * El `down` solo quita las columnas: los archivos siguen en `file_media` y la limpieza de archivos
 * sin uso decide su destino.
 */
return new class extends Migration
{
    /** Columnas nuevas de `ent.dependencia`. */
    private const COLUMNAS_DEPENDENCIA = ['imagen_uuid', 'organigrama_uuid', 'responsable_foto_uuid'];

    public function up(): void
    {
        Schema::table('ent.dependencia', function (Blueprint $table): void {
            foreach (self::COLUMNAS_DEPENDENCIA as $columna) {
                $table->foreignUuid($columna)->nullable()->constrained('file_media', 'uuid')->restrictOnDelete();
            }
        });

        Schema::table('per.persona', function (Blueprint $table): void {
            $table->foreignUuid('foto_uuid')->nullable()->constrained('file_media', 'uuid')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('per.persona', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('foto_uuid');
        });

        Schema::table('ent.dependencia', function (Blueprint $table): void {
            foreach (self::COLUMNAS_DEPENDENCIA as $columna) {
                $table->dropConstrainedForeignId($columna);
            }
        });
    }
};
