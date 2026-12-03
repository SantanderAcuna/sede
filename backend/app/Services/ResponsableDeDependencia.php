<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Dependencia;
use App\Models\Persona;
use App\Models\Vinculacion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * La relación «responsable de» entre una dependencia y un servidor del directorio.
 *
 * El responsable es un servidor (`per.persona` con su `per.vinculacion` marcada `es_responsable`); la
 * dependencia conserva su nombre, cargo y foto como copia publicada (`responsable_nombre`,
 * `responsable_cargo`, `responsable_foto_uuid`), que es lo que leen el sitio y el formulario de la
 * dependencia. Esta clase mantiene ambos lados de acuerdo, y es el único lugar que lo hace:
 *
 * - `asegurar`: al sembrar, crea el servidor de quien la dependencia ya nombra, si falta.
 * - `desdeLaDependencia`: la dependencia se editó en el panel; el servidor sigue lo que dice.
 * - `haciaLaDependencia`: un servidor quedó como responsable; la dependencia copia sus datos.
 * - `liberar`: un servidor dejó de ser responsable; la dependencia queda sin responsable publicado.
 *
 * A lo sumo hay un responsable vigente por dependencia: lo garantiza un índice único de la base, y aquí
 * se desmarca al anterior antes de marcar al nuevo.
 */
final class ResponsableDeDependencia
{
    /** Cargo con el que se publica a un responsable cuya dependencia no dice cuál es. */
    private const CARGO_POR_DEFECTO = 'Responsable de la dependencia';

    /** Código del tipo de vinculación con el que se crea a un responsable sembrado. */
    private const TIPO_VINCULACION = 'servidor_publico';

    /**
     * Crea el servidor responsable de la dependencia si todavía no existe.
     *
     * Es idempotente y no sobrescribe: si ya hay un responsable vigente solo completa lo que le falta
     * (la foto que la dependencia tenga y el servidor no). Si la dependencia no nombra responsable,
     * no hace nada.
     *
     * @param  Dependencia  $dependencia  Dependencia activa que puede nombrar a su responsable.
     * @return bool Si creó o marcó un servidor.
     */
    public function asegurar(Dependencia $dependencia): bool
    {
        $nombre = trim((string) $dependencia->responsable_nombre);
        if ($nombre === '' || $dependencia->retirado_en !== null) {
            return false;
        }

        $vigente = $this->vigente($dependencia);
        if ($vigente !== null) {
            $this->completarFoto($vigente->persona, $dependencia);

            return false;
        }

        $this->crearOMarcar($dependencia, $nombre);

        return true;
    }

    /**
     * La dependencia se editó: el servidor responsable sigue lo que ella dice.
     *
     * Con nombre, actualiza el nombre y el cargo del servidor vigente, o lo crea. Sin nombre, el
     * servidor deja de ser responsable (sigue en el directorio como servidor).
     */
    public function desdeLaDependencia(Dependencia $dependencia): void
    {
        $nombre = trim((string) $dependencia->responsable_nombre);
        $vigente = $this->vigente($dependencia);

        if ($nombre === '') {
            if ($vigente !== null) {
                $vigente->update(['es_responsable' => false]);
            }

            return;
        }

        if ($vigente === null) {
            $this->crearOMarcar($dependencia, $nombre);

            return;
        }

        $vigente->persona->update(['nombres_apellidos' => $nombre]);
        $vigente->update(['cargo' => $this->cargo($dependencia)]);
        $this->completarFoto($vigente->persona, $dependencia);
    }

    /**
     * Un servidor quedó como responsable de su dependencia: la dependencia copia su nombre, cargo y foto.
     *
     * Desmarca antes a quien lo era, para respetar el índice único.
     */
    public function haciaLaDependencia(Vinculacion $vinculacion): void
    {
        DB::transaction(function () use ($vinculacion): void {
            Vinculacion::query()
                ->where('dependencia_id', $vinculacion->dependencia_id)
                ->where('es_responsable', true)
                ->whereNull('retirado_en')
                ->whereKeyNot($vinculacion->id)
                ->update(['es_responsable' => false]);

            if (! $vinculacion->es_responsable) {
                $vinculacion->update(['es_responsable' => true]);
            }

            $this->reflejar($vinculacion);
        });
    }

    /**
     * Copia a la dependencia los datos actuales de su servidor responsable (nombre, cargo y foto).
     *
     * Se llama también cuando cambia la foto del servidor, para que el sitio la muestre.
     */
    public function reflejar(Vinculacion $vinculacion): void
    {
        $persona = $vinculacion->persona;

        Dependencia::query()->whereKey($vinculacion->dependencia_id)->update([
            'responsable_nombre' => $persona->nombres_apellidos,
            'responsable_cargo' => $vinculacion->cargo,
            'responsable_foto_uuid' => $persona->foto_uuid,
        ]);
    }

    /**
     * Un servidor dejó de ser responsable (o se retiró): la dependencia queda sin responsable publicado.
     */
    public function liberar(Vinculacion $vinculacion): void
    {
        if (! $vinculacion->es_responsable) {
            return;
        }

        Dependencia::query()->whereKey($vinculacion->dependencia_id)->update([
            'responsable_nombre' => null,
            'responsable_cargo' => null,
            'responsable_foto_uuid' => null,
        ]);
    }

    /**
     * El vínculo vigente de quien dirige la dependencia, o null si no tiene responsable vigente.
     *
     * Vigente es sin fecha de fin, o con fecha de fin hoy o después: quien ya pasó su `hasta` dejó de dirigir.
     */
    public function vigente(Dependencia $dependencia): ?Vinculacion
    {
        return Vinculacion::query()
            ->with('persona')
            ->vigentes()
            ->where('dependencia_id', $dependencia->id)
            ->where('es_responsable', true)
            ->first();
    }

    /**
     * Suelta a los responsables cuya vinculación ya terminó (pasó su fecha `hasta`).
     *
     * La dependencia queda sin responsable publicado y el servidor sigue en el directorio como servidor. Se
     * ejecuta a diario: sin esto, quien terminó seguiría ocupando el lugar de responsable (el índice único de
     * la base no puede mirar la fecha de hoy) y la copia publicada en la dependencia seguiría mostrándolo.
     *
     * @return int Cuántos responsables se soltaron; 0 si ninguna vinculación había terminado.
     */
    public function liberarVencidos(): int
    {
        $vencidos = Vinculacion::query()
            ->where('es_responsable', true)
            ->whereNull('retirado_en')
            ->whereNotNull('hasta')
            ->where('hasta', '<', Carbon::today()->toDateString())
            ->get();

        foreach ($vencidos as $vinculo) {
            DB::transaction(function () use ($vinculo): void {
                $this->liberar($vinculo);
                $vinculo->update(['es_responsable' => false]);
            });
        }

        return $vencidos->count();
    }

    /**
     * Marca como responsable al servidor de ese nombre que ya trabaja en la dependencia, o crea uno.
     */
    private function crearOMarcar(Dependencia $dependencia, string $nombre): void
    {
        DB::transaction(function () use ($dependencia, $nombre): void {
            $existente = Vinculacion::query()
                ->with('persona')
                ->where('dependencia_id', $dependencia->id)
                ->whereNull('retirado_en')
                ->get()
                ->first(fn (Vinculacion $vinculo): bool => $this->normalizar($vinculo->persona->nombres_apellidos) === $this->normalizar($nombre));

            if ($existente !== null) {
                $existente->update(['es_responsable' => true, 'cargo' => $this->cargo($dependencia)]);
                $this->completarFoto($existente->persona, $dependencia);

                return;
            }

            $persona = Persona::create([
                'nombres_apellidos' => $nombre,
                'foto_uuid' => $dependencia->responsable_foto_uuid,
                'fecha_publicacion' => now(),
            ]);

            Vinculacion::create([
                'uuid' => (string) Str::uuid(),
                'persona_id' => $persona->id,
                'dependencia_id' => $dependencia->id,
                'tipo_vinculacion_id' => (int) DB::table('ref.tipos_vinculacion')->where('codigo', self::TIPO_VINCULACION)->value('id'),
                'cargo' => $this->cargo($dependencia),
                'desde' => ($dependencia->fecha_publicacion ?? now())->toDateString(),
                'es_responsable' => true,
                'fecha_publicacion' => now(),
            ]);
        });
    }

    /**
     * Da al servidor la foto de la dependencia si él no tiene una propia.
     */
    private function completarFoto(Persona $persona, Dependencia $dependencia): void
    {
        if ($persona->foto_uuid === null && $dependencia->responsable_foto_uuid !== null) {
            $persona->update(['foto_uuid' => $dependencia->responsable_foto_uuid]);
        }
    }

    private function cargo(Dependencia $dependencia): string
    {
        $cargo = trim((string) $dependencia->responsable_cargo);

        return $cargo === '' ? self::CARGO_POR_DEFECTO : $cargo;
    }

    /**
     * Minúsculas, sin tildes y con espacios simples, para decidir si dos nombres son la misma persona.
     */
    private function normalizar(string $texto): string
    {
        return Str::squish(Str::lower(Str::ascii($texto)));
    }
}
