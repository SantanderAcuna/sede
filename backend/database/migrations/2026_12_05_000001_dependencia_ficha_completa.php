<?php

declare(strict_types=1);

use App\Enums\TipoDependencia;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 1 · la ficha completa de una dependencia (vista individual del sitio).
 *
 * - Columnas: `tipo`, `mision`, `vision`, `secciones` (json), `responsable_perfil` (json) y
 *   `fuente_url`. Las secciones conservan, tal como las publica la Alcaldía, los apartados que no
 *   caben en una columna (información de interés, marco normativo, deberes…).
 * - Unicidad: el nombre deja de ser único en toda la tabla y pasa a serlo dentro de su entidad y su
 *   padre, solo entre dependencias activas. El organigrama oficial repite nombres («Oficina de Apoyo
 *   a la Gestión» cuelga de tres secretarías) y obligaba a inventar sufijos. `NULL` no cuenta como
 *   igual en un índice corriente, por eso el padre y la entidad entran con `COALESCE`.
 * - Datos: `direccion` y `horario` entran como tipos de contacto, sin columnas nuevas.
 *
 * - `tipo` lleva un CHECK con los valores de `TipoDependencia` (ADR 0007: un CHECK en cada enumeración).
 *
 * El `down` restaura la unicidad global del nombre. Si ya hay nombres repetidos se niega y los lista
 * sin cambiar nada, igual que `mediateca_contraer`: renombrarlos borraría los nombres oficiales.
 */
return new class extends Migration
{
    /** La restricción única global del nombre, nacida con la tabla (no es un índice suelto). */
    private const RESTRICCION_ANTERIOR = 'dependencias_nombre_unique';

    private const INDICE_NUEVO = 'dependencia_nombre_unico_por_padre';

    private const CHECK_TIPO = 'ck_dependencia_tipo';

    /** Tipos de contacto que esta migración añade: código y nombre visible. */
    private const TIPOS_DE_CONTACTO = [
        'direccion' => 'Dirección',
        'horario' => 'Horario de atención',
    ];

    public function up(): void
    {
        Schema::table('ent.dependencia', function (Blueprint $table): void {
            $table->string('tipo', 40)->nullable();
            $table->text('mision')->nullable();
            $table->text('vision')->nullable();
            $table->jsonb('secciones')->nullable();
            $table->jsonb('responsable_perfil')->nullable();
            $table->string('fuente_url', 500)->nullable();
        });

        DB::statement('ALTER TABLE ent.dependencia DROP CONSTRAINT IF EXISTS '.self::RESTRICCION_ANTERIOR);
        DB::statement(
            'CREATE UNIQUE INDEX '.self::INDICE_NUEVO.' ON ent.dependencia '
            .'(COALESCE(entidad_id, 0), COALESCE(dependencia_padre_id, 0), nombre) WHERE retirado_en IS NULL',
        );

        $valores = implode(', ', array_map(static fn (string $valor): string => "'{$valor}'", TipoDependencia::valores()));
        DB::statement('ALTER TABLE ent.dependencia ADD CONSTRAINT '.self::CHECK_TIPO." CHECK (tipo IN ({$valores}))");

        $this->sembrarTiposDeContacto();
    }

    public function down(): void
    {
        $this->exigirNombresUnicos();

        DB::statement('ALTER TABLE ent.dependencia DROP CONSTRAINT IF EXISTS '.self::CHECK_TIPO);
        DB::statement('DROP INDEX IF EXISTS ent.'.self::INDICE_NUEVO);
        DB::statement('ALTER TABLE ent.dependencia ADD CONSTRAINT '.self::RESTRICCION_ANTERIOR.' UNIQUE (nombre)');

        DB::table('ref.tipos_contacto')
            ->whereIn('codigo', array_keys(self::TIPOS_DE_CONTACTO))
            ->whereNotExists(fn ($consulta) => $consulta->select(DB::raw(1))->from('ent.contacto')->whereColumn('ent.contacto.tipo_contacto_id', 'ref.tipos_contacto.id'))
            ->delete();

        Schema::table('ent.dependencia', function (Blueprint $table): void {
            $table->dropColumn(['tipo', 'mision', 'vision', 'secciones', 'responsable_perfil', 'fuente_url']);
        });
    }

    /**
     * Añade los tipos de contacto de dirección y horario sin duplicar los que ya existan.
     */
    private function sembrarTiposDeContacto(): void
    {
        $ahora = now();
        $orden = (int) DB::table('ref.tipos_contacto')->max('orden');

        foreach (self::TIPOS_DE_CONTACTO as $codigo => $nombre) {
            DB::table('ref.tipos_contacto')->insertOrIgnore([
                'codigo' => $codigo,
                'nombre' => $nombre,
                'orden' => ++$orden,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }

    /**
     * Se niega a volver a la unicidad global si hay nombres repetidos, sin cambiar nada.
     *
     * @throws RuntimeException Con la lista de nombres repetidos y cuántas veces aparece cada uno.
     */
    private function exigirNombresUnicos(): void
    {
        $repetidos = DB::table('ent.dependencia')
            ->select('nombre', DB::raw('count(*) as veces'))
            ->groupBy('nombre')
            ->havingRaw('count(*) > 1')
            ->orderBy('nombre')
            ->get();

        if ($repetidos->isEmpty()) {
            return;
        }

        throw new RuntimeException(
            "Hay {$repetidos->count()} nombre(s) de dependencia repetidos; el rollback no cambió nada. "
            ."Volver a la unicidad global exige renombrarlos a mano:\n"
            .$repetidos->map(fn (object $fila): string => "{$fila->nombre} ({$fila->veces})")->implode("\n")
        );
    }
};
