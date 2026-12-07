<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Completa la misión y la visión oficiales de las dependencias y el responsable del Despacho del Alcalde.
 *
 * La siembra de la estructura corre una sola vez, así que una base ya sembrada (staging, producción)
 * no recibe estos textos por esa vía. Solo se escriben los campos que siguen vacíos: lo que la
 * Entidad ya cargó o corrigió desde el panel no se toca. Los textos salen de
 * `database/seeders/data/misiones_visiones.json` (páginas oficiales de cada dependencia).
 *
 * El `down` no hace nada a propósito: no distingue un texto sembrado de uno que la Entidad escribió
 * o editó después, y quitarlo borraría su trabajo.
 */
return new class extends Migration
{
    private const ARCHIVO = 'seeders/data/misiones_visiones.json';

    private const DESPACHO = 'Despacho del Alcalde';

    private const ALCALDE_NOMBRE = 'Carlos Pinedo Cuello';

    private const ALCALDE_CARGO = 'Alcalde Distrital';

    public function up(): void
    {
        $datos = json_decode((string) file_get_contents(database_path(self::ARCHIVO)), true, 512, JSON_THROW_ON_ERROR);

        foreach ($datos['dependencias'] as $nombre => $textos) {
            foreach (['mision', 'vision'] as $campo) {
                if (isset($textos[$campo])) {
                    $this->completar($nombre, $campo, (string) $textos[$campo]);
                }
            }
        }

        $this->completar(self::DESPACHO, 'responsable_nombre', self::ALCALDE_NOMBRE);
        $this->completar(self::DESPACHO, 'responsable_cargo', self::ALCALDE_CARGO);
    }

    public function down(): void
    {
        // Sin reversa: ver el comentario de la clase.
    }

    /**
     * Escribe el valor en las dependencias activas con ese nombre cuyo campo está vacío.
     */
    private function completar(string $nombre, string $campo, string $valor): void
    {
        DB::table('ent.dependencia')
            ->where('nombre', $nombre)
            ->whereNull('retirado_en')
            ->where(fn ($consulta) => $consulta->whereNull($campo)->orWhere($campo, ''))
            ->update([$campo => $valor, 'updated_at' => now()]);
    }
};
