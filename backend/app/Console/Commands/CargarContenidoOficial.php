<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CargaDeContenidoOficial;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Carga las fotos, logos, organigramas de procedimientos y perfiles que la Alcaldía publica en su portal
 * oficial, usando los archivos que viajan con el repositorio. Solo llena lo que sigue vacío.
 */
final class CargarContenidoOficial extends Command
{
    protected $signature = 'dependencias:cargar-contenido-oficial';

    protected $description = 'Carga fotos, logos, organigramas y perfiles oficiales en las dependencias que no los tienen';

    public function handle(CargaDeContenidoOficial $carga): int
    {
        try {
            $cuenta = $carga->cargar(database_path('seeders/data/oficial'));
        } catch (InvalidArgumentException $excepcion) {
            $this->error($excepcion->getMessage());

            return self::FAILURE;
        }

        $this->info("Imágenes guardadas: {$cuenta['imagenes']}. Perfiles completados: {$cuenta['perfiles']}. Dependencias que no existen en la base: {$cuenta['omitidas']}.");

        return self::SUCCESS;
    }
}
