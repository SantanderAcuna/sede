<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Cms\Sitio;
use App\Services\Cms\MigradorDeMenuDelSitio;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Copia el menú del sitio de `public.menus` al CMS y comprueba que quedó equivalente (F7.7).
 *
 * Es **idempotente** y no destructivo: la tabla de origen no se toca y un menú que el CMS ya tiene no se vuelve a copiar,
 * así que se puede correr en cada despliegue sin pisar lo que se edite en el panel. Con `--verificar` no escribe: solo
 * compara y termina con error si el menú del CMS no equivale al anterior.
 */
final class MigrarMenuDelSitio extends Command
{
    protected $signature = 'cms:migrar-menu
        {--verificar : Solo comprueba que el menú del CMS equivale al anterior, sin copiar nada}';

    protected $description = 'Copia el menú del sitio de public.menus al CMS y comprueba su equivalencia.';

    public function handle(MigradorDeMenuDelSitio $migrador): int
    {
        $sitio = $this->sitioPrincipal();
        if ($sitio === null) {
            $this->warn('No hay sitio principal en el CMS: no se copió nada.');

            return self::SUCCESS;
        }

        if ($this->option('verificar') !== true) {
            $informe = $migrador->migrar($sitio);
            $this->info(sprintf('Menús creados: %s. Ya estaban: %s. Ítems copiados: %d.', $this->lista($informe['creados']), $this->lista($informe['existentes']), $informe['items']));
            foreach ($informe['omitidos'] as $omitido) {
                $this->warn("Omitido: {$omitido}");
            }
        }

        $diferencias = $migrador->diferencias();
        foreach ($diferencias as $diferencia) {
            $this->error($diferencia);
        }
        if ($diferencias === []) {
            $this->info('El menú del CMS equivale al anterior.');
        }

        return $diferencias === [] ? self::SUCCESS : self::FAILURE;
    }

    private function sitioPrincipal(): ?Sitio
    {
        $tipo = DB::table('cms.tipo_sitio')->where('codigo', 'principal')->value('id');

        return $tipo === null ? null : Sitio::query()->where('tipo_sitio_id', $tipo)->whereNull('dependencia_id')->orderBy('id')->first();
    }

    /** @param  list<string>  $codigos */
    private function lista(array $codigos): string
    {
        return $codigos === [] ? 'ninguno' : implode(', ', $codigos);
    }
}
