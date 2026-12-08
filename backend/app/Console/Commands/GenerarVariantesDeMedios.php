<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Contracts\Repositories\Cms\MedioRepositoryInterface;
use App\Contracts\Services\Cms\MedioServiceInterface;
use Illuminate\Console\Command;
use Throwable;

/**
 * Genera las variantes responsivas de las imágenes de la mediateca que se subieron antes de que existieran.
 *
 * Las imágenes nuevas las generan al subirse; este comando completa las anteriores. Es idempotente: solo toca las imágenes activas que
 * todavía no tienen ninguna variante. Una imagen demasiado pequeña para necesitarlas no queda con variantes, así que se vuelve a
 * revisar en cada corrida (es barato: no genera nada). Si una imagen falla, lo lista y sigue con las demás.
 */
final class GenerarVariantesDeMedios extends Command
{
    protected $signature = 'medios:generar-variantes {--limite=500 : Cuántas imágenes revisar como máximo en esta corrida}';

    protected $description = 'Genera las variantes responsivas de las imágenes de la mediateca que aún no las tienen.';

    public function handle(MedioRepositoryInterface $repositorio, MedioServiceInterface $medios): int
    {
        $imagenes = $repositorio->imagenesSinVariantes(max(1, (int) $this->option('limite')));
        $conVariantes = 0;
        $variantes = 0;
        $fallidas = [];

        foreach ($imagenes as $imagen) {
            try {
                $creadas = $medios->generarVariantes($imagen);
            } catch (Throwable $error) {
                $fallidas[] = "{$imagen->uuid}: {$error->getMessage()}";

                continue;
            }
            $variantes += $creadas;
            $conVariantes += $creadas > 0 ? 1 : 0;
        }

        $this->info(sprintf('Revisadas %d imágenes: %d con variantes nuevas (%d en total).', count($imagenes), $conVariantes, $variantes));
        foreach ($fallidas as $linea) {
            $this->error($linea);
        }

        return $fallidas === [] ? self::SUCCESS : self::FAILURE;
    }
}
