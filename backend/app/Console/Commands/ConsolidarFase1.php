<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Entidad;
use App\Models\RedSocial;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Consolida los datos de la Fase 1 antes de retirar los JSON de `ent.entidad`.
 *
 * Pasos:
 * 1. Garantiza la entidad raíz (la crea con su nombre oficial si no existe).
 * 2. Rellena `ent.dependencia.entidad_id`.
 * 3. Copia `redes` (JSON) a `ent.red_social`.
 * 4. Copia `datos_por_confirmar` (JSON) a `ent.dato_por_confirmar`.
 * 5. Con `--aplicar`, impone `ent.dependencia.entidad_id NOT NULL`.
 *
 * Sin `--aplicar` es un ensayo: informa lo que haría y no escribe.
 */
final class ConsolidarFase1 extends Command
{
    protected $signature = 'sede:f1-consolidar {--aplicar : Escribe los cambios y aplica NOT NULL}';

    protected $description = 'Consolida entidad raíz, redes, datos por confirmar y entidad_id obligatorio (Fase 1)';

    public function handle(): int
    {
        $aplicar = (bool) $this->option('aplicar');

        $entidad = Entidad::query()->orderBy('id')->first();
        if ($entidad === null) {
            $this->warn('No hay entidad: se creará la raíz con su nombre oficial.');
            if ($aplicar) {
                $entidad = Entidad::create([
                    'nombre' => 'Alcaldía Distrital de Santa Marta',
                    'sigla' => 'D.T.C.H.',
                ]);
            }
        }

        $sinEntidad = (int) DB::table('ent.dependencia')->whereNull('entidad_id')->count();
        $this->line("Dependencias sin entidad: {$sinEntidad}");

        $redes = $entidad === null ? [] : $entidad->redes;
        $this->line('Redes en JSON: '.count($redes));

        $pendientes = $entidad === null ? [] : $entidad->datos_por_confirmar;
        $this->line('Datos por confirmar en JSON: '.count($pendientes));

        if (! $aplicar) {
            $this->info('Ensayo: no se escribió nada. Use --aplicar para ejecutar.');

            return self::SUCCESS;
        }

        if ($entidad === null) {
            return self::FAILURE;
        }

        DB::transaction(function () use ($entidad, $redes, $pendientes): void {
            DB::table('ent.dependencia')
                ->whereNull('entidad_id')
                ->update(['entidad_id' => $entidad->id]);

            foreach ($redes as $red) {
                if (! is_array($red) || ! isset($red['red'], $red['url'])) {
                    continue;
                }
                $redSocialId = RedSocial::query()->where('codigo', $red['red'])->value('id');
                if ($redSocialId === null) {
                    continue;
                }
                DB::table('ent.red_social')->updateOrInsert(
                    ['entidad_id' => $entidad->id, 'red_social_id' => $redSocialId],
                    ['url' => (string) $red['url'], 'updated_at' => now(), 'created_at' => now()],
                );
            }

            foreach ($pendientes as $campo) {
                DB::table('ent.dato_por_confirmar')->updateOrInsert(
                    ['entidad_id' => $entidad->id, 'campo' => (string) $campo],
                    ['updated_at' => now(), 'created_at' => now()],
                );
            }

            DB::statement('UPDATE ent.dependencia SET entidad_id = (SELECT id FROM ent.entidad ORDER BY id LIMIT 1) WHERE entidad_id IS NULL');
            DB::statement('ALTER TABLE ent.dependencia ALTER COLUMN entidad_id SET NOT NULL');
        });

        $this->info('Consolidación aplicada: redes, datos por confirmar y entidad_id NOT NULL.');

        return self::SUCCESS;
    }
}
