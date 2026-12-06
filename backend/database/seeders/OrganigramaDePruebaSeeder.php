<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Dependencia;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Descripción textual de prueba para el organigrama (1.2, H-04).
 *
 * La descripción es un dato **editorial** de cada dependencia: se edita en el panel y se publica en
 * `/dependencias/{uuid}`. Sin contenido, la ficha del organigrama queda a medias aunque el árbol y la
 * tabla de dependencias funcionen. Este sembrador pone un texto **ficticio** en la primera dependencia
 * activa para que staging permita ver y probar el campo; no sustituye el texto oficial de la Entidad.
 *
 * # Dónde NO debe correr
 *
 * Igual que `ServidoresDePruebaSeeder`:
 *
 *   - no está en `SedeSeeder` de forma incondicional: solo en el bloque de datos de prueba;
 *   - solo corre en `local`, `testing` o cuando `datos_de_prueba.permitir` está encendido
 *     (`SEDE_ENTORNO=staging` o `PERMITIR_DATOS_DE_PRUEBA=1` en el comando manual);
 *   - **no pisa** una descripción que ya exista: si la Entidad cargó el texto oficial, se respeta.
 *
 * Es idempotente: ejecutarlo dos veces deja el mismo texto y no crea filas.
 */
final class OrganigramaDePruebaSeeder extends Seeder
{
    public const DESCRIPCION = 'Descripción de prueba (ficticia) del organigrama: este texto existe solo en staging para comprobar la descripción textual de la dependencia. No es información oficial.';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) && ! config('datos_de_prueba.permitir')) {
            throw new RuntimeException(
                'La descripción de prueba del organigrama no se siembra aquí: este entorno no tiene '
                .'PERMITIR_DATOS_DE_PRUEBA. La sede no publica textos inventados.'
            );
        }

        $dependencia = Dependencia::query()
            ->whereNull('retirado_en')
            ->orderBy('nombre')
            ->first();

        if ($dependencia === null) {
            throw new RuntimeException('No hay dependencias activas: corra antes EstructuraOrganizacionalSeeder.');
        }

        $actual = $dependencia->organigrama_descripcion;
        if ($actual !== null && trim((string) $actual) !== '') {
            return;
        }

        $dependencia->update(['organigrama_descripcion' => self::DESCRIPCION]);
    }
}
