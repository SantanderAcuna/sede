<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ResponsableDeDependencia;
use Illuminate\Console\Command;

/**
 * Suelta a los responsables de dependencia cuya vinculación ya terminó.
 *
 * Una vinculación vale hasta su fecha `hasta` inclusive. Pasado ese día, el servidor deja de ser el
 * responsable de su dependencia y esta queda sin responsable publicado. La agenda lo ejecuta a diario.
 */
final class LiberarResponsablesVencidos extends Command
{
    protected $signature = 'responsables:liberar-vencidos';

    protected $description = 'Suelta a los responsables de dependencia cuya vinculación ya terminó';

    public function handle(ResponsableDeDependencia $responsables): int
    {
        $this->info("Responsables liberados: {$responsables->liberarVencidos()}.");

        return self::SUCCESS;
    }
}
