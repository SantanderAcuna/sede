<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Importa departamentos y municipios desde el archivo DIVIPOLA del DANE.
 *
 * Fuente aceptada: el CSV derivado del archivo oficial «DIVIPOLA octubre 2026»
 * (columnas: código y nombre de departamento, código y nombre de municipio).
 * Solo carga las 33 entidades departamentales y los 1.122 municipios: los
 * centros poblados no forman parte de este catálogo.
 */
final class ImportarDivipola extends Command
{
    protected $signature = 'divipola:importar
                            {archivo=database/data/divipola_2026.csv : Ruta del CSV de DIVIPOLA}
                            {--dry-run : Valida el archivo sin escribir en la base de datos}';

    protected $description = 'Carga departamentos y municipios (DANE DIVIPOLA) en ref.departamentos y ref.municipios';

    private const FUENTE = 'DANE, DIVIPOLA octubre 2026';

    public function handle(): int
    {
        $ruta = (string) $this->argument('archivo');
        if (! str_starts_with($ruta, '/')) {
            $ruta = base_path($ruta);
        }

        if (! is_file($ruta)) {
            $this->error("No existe el archivo: {$ruta}");

            return self::FAILURE;
        }

        $filas = $this->leer($ruta);
        if ($filas === []) {
            $this->error('El archivo no contiene filas válidas.');

            return self::FAILURE;
        }

        $departamentos = [];
        foreach ($filas as $fila) {
            $departamentos[$fila['codigo_departamento']] = $fila['nombre_departamento'];
        }

        $this->info(sprintf(
            'Archivo: %d municipios, %d departamentos distintos.',
            count($filas),
            count($departamentos),
        ));

        if (count($departamentos) !== 33 || count($filas) !== 1122) {
            $this->error('El archivo no cumple las cifras verificadas de DIVIPOLA (33 departamentos, 1.122 municipios).');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $this->info('Dry-run: no se escribió nada.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($filas, $departamentos): void {
            $ids = [];
            $orden = 0;
            foreach ($departamentos as $codigo => $nombre) {
                $orden++;
                DB::table('ref.departamentos')->updateOrInsert(
                    ['codigo' => $codigo],
                    [
                        'nombre' => $nombre,
                        'fuente_legal' => self::FUENTE,
                        'esta_activo' => true,
                        'orden' => $orden,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ],
                );
                $ids[$codigo] = (int) DB::table('ref.departamentos')->where('codigo', $codigo)->value('id');
            }

            $orden = 0;
            foreach ($filas as $fila) {
                $orden++;
                DB::table('ref.municipios')->updateOrInsert(
                    ['codigo' => $fila['codigo_municipio']],
                    [
                        'nombre' => $fila['nombre_municipio'],
                        'departamento_id' => $ids[$fila['codigo_departamento']],
                        'fuente_legal' => self::FUENTE,
                        'esta_activo' => true,
                        'orden' => $orden,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ],
                );
            }
        });

        $this->info(sprintf(
            'Importado: %d departamentos y %d municipios.',
            DB::table('ref.departamentos')->count(),
            DB::table('ref.municipios')->count(),
        ));

        return self::SUCCESS;
    }

    /** @return list<array{codigo_departamento: string, nombre_departamento: string, codigo_municipio: string, nombre_municipio: string}> */
    private function leer(string $ruta): array
    {
        $gestor = fopen($ruta, 'rb');
        if ($gestor === false) {
            return [];
        }

        $cabecera = fgetcsv($gestor);
        if ($cabecera === false) {
            fclose($gestor);

            return [];
        }

        $columnas = array_map(static fn ($c): string => trim((string) $c), $cabecera);
        $indice = array_flip($columnas);
        $necesarias = ['codigo_departamento', 'nombre_departamento', 'codigo_municipio', 'nombre_municipio'];
        foreach ($necesarias as $columna) {
            if (! isset($indice[$columna])) {
                fclose($gestor);

                return [];
            }
        }

        $filas = [];
        while (($datos = fgetcsv($gestor)) !== false) {
            $departamento = trim((string) ($datos[$indice['codigo_departamento']] ?? ''));
            $municipio = trim((string) ($datos[$indice['codigo_municipio']] ?? ''));
            if ($departamento === '' || $municipio === '') {
                continue;
            }
            $filas[] = [
                'codigo_departamento' => str_pad($departamento, 2, '0', STR_PAD_LEFT),
                'nombre_departamento' => trim((string) ($datos[$indice['nombre_departamento']] ?? '')),
                'codigo_municipio' => str_pad($municipio, 5, '0', STR_PAD_LEFT),
                'nombre_municipio' => trim((string) ($datos[$indice['nombre_municipio']] ?? '')),
            ];
        }
        fclose($gestor);

        return $filas;
    }
}
