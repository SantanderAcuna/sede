<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\CargaDeContenidoOficial;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

/**
 * Siembra el contenido oficial de las dependencias: fotos, logos, organigramas de procedimientos y
 * perfiles. Corre en cada despliegue dentro de `SedeSeeder`, y es seguro hacerlo: solo llena lo que
 * sigue vacío, así que lo que la Entidad cargue desde el panel no se pisa.
 *
 * Se apaga con `SEDE_CARGAR_CONTENIDO_OFICIAL=false` (las pruebas lo hacen para no escribir archivos
 * en disco en cada corrida).
 */
final class ContenidoOficialSeeder extends Seeder
{
    public function run(CargaDeContenidoOficial $carga): void
    {
        if (! filter_var(env('SEDE_CARGAR_CONTENIDO_OFICIAL', true), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        try {
            $cuenta = $carga->cargar(database_path('seeders/data/oficial'));
        } catch (InvalidArgumentException $excepcion) {
            $this->command?->warn('Contenido oficial: '.$excepcion->getMessage());

            return;
        }

        $this->command?->info("Contenido oficial: {$cuenta['imagenes']} imágenes y {$cuenta['perfiles']} perfiles cargados.");
    }
}
