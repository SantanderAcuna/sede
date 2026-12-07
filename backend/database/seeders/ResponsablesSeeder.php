<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Dependencia;
use App\Services\ResponsableDeDependencia;
use Illuminate\Database\Seeder;

/**
 * Registra como servidor a quien cada dependencia nombra como responsable (el Alcalde, los
 * secretarios, los directores y jefes), para que salgan en el directorio de servidores con su perfil.
 *
 * Corre en cada despliegue dentro de `SedeSeeder` y es idempotente: solo crea el servidor que falta y
 * no pisa lo que se haya editado en el panel.
 */
final class ResponsablesSeeder extends Seeder
{
    public function run(ResponsableDeDependencia $responsables): void
    {
        $creados = 0;

        foreach (Dependencia::query()->activas()->whereNotNull('responsable_nombre')->orderBy('id')->get() as $dependencia) {
            $creados += $responsables->asegurar($dependencia) ? 1 : 0;
        }

        $this->command?->info("Responsables: {$creados} servidores registrados.");
    }
}
