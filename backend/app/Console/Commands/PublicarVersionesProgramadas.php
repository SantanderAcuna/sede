<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\Services\Cms\VersionPaginaServiceInterface;
use Illuminate\Console\Command;

/**
 * Publica las versiones de página programadas cuya hora ya llegó (CMS, F7.2b).
 *
 * Lo ejecuta el planificador cada minuto. Es idempotente: una versión ya publicada no vuelve a tocarse, y si una
 * falla se informa y las demás siguen.
 */
final class PublicarVersionesProgramadas extends Command
{
    protected $signature = 'cms:publicar-programadas';

    protected $description = 'Publica las versiones de página programadas cuya hora de publicación ya llegó.';

    public function handle(VersionPaginaServiceInterface $versiones): int
    {
        $publicadas = $versiones->publicarProgramadas();
        $this->info("Versiones publicadas: {$publicadas}.");

        return self::SUCCESS;
    }
}
