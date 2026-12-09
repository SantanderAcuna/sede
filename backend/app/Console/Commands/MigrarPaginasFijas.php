<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Cms\Sitio;
use App\Services\Cms\MigradorDePaginasFijas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Crea en el CMS las páginas que el sitio tenía escritas en código (F7.8). Es repetible: la llama `SedeSeeder`.
 */
final class MigrarPaginasFijas extends Command
{
    protected $signature = 'cms:migrar-paginas';

    protected $description = 'Crea y publica en el CMS las páginas fijas del sitio que no estén y actualiza las que nadie ha editado.';

    public function handle(MigradorDePaginasFijas $migrador): int
    {
        $tipo = DB::table('cms.tipo_sitio')->where('codigo', 'principal')->value('id');
        $sitio = $tipo === null ? null : Sitio::query()->where('tipo_sitio_id', $tipo)->whereNull('dependencia_id')->orderBy('id')->first();
        if ($sitio === null) {
            $this->warn('No hay sitio principal en el CMS: no se creó nada.');

            return self::SUCCESS;
        }

        $informe = $migrador->migrar($sitio);
        $this->info('Páginas creadas: '.($informe['creadas'] === [] ? 'ninguna' : implode(', ', $informe['creadas'])).'.');
        $this->info('Páginas actualizadas: '.($informe['actualizadas'] === [] ? 'ninguna' : implode(', ', $informe['actualizadas'])).'.');

        return self::SUCCESS;
    }
}
