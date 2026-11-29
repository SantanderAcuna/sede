<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Monitoreo\AvisoPorIncidencia;
use App\Services\Monitoreo\CanalDeAviso;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * DISP-01, señales internas de nginx (ADR-0010, D6 de `docs/plan-pendientes-fase-0.md`).
 * Solo LEE; no corrige nada.
 *
 *  1. una línea `[crit]` nueva en `crit.log` (nginx la escribe con `error_log … crit`);
 *  2. copias `STALE` servidas en cada uno de los últimos 5 minutos completos (`stale.log`, `access_log … if=`):
 *     la caché tapa a un PHP caído o lento, y la sonda de fuera no lo ve. Se avisa una vez por racha.
 *
 * Los dos archivos viven en el volumen `registros-nginx`, que el `scheduler` monta en solo lectura. Se lee solo lo
 * nuevo de cada uno (la posición se guarda en la caché); si un archivo encoge, nginx lo vació al arrancar y se
 * vuelve a leer desde el principio. El aviso es genérico, como el de Redis: el repositorio es público.
 *
 * Ese estado vive en el almacén `monitoreo.nginx.almacen` (en disco), no en la caché por omisión: en el servidor
 * esa es Redis, y con Redis caído PHP suele fallar y nginx servir copias viejas, justo lo que hay que avisar. Vale
 * en disco por la misma razón que los candados de la agenda: hay un solo `scheduler` (ADR-0009).
 */
final class VigilarNginx extends Command
{
    private const MINUTOS_DE_RACHA = 5;

    /** Minutos de `stale.log` que se recuerdan entre corridas; de sobra para una racha de 5. */
    private const MINUTOS_RECORDADOS = 15;

    private const CLAVE_POSICION = 'monitoreo:nginx:posicion:';

    private const CLAVE_MINUTOS_STALE = 'monitoreo:nginx:minutos-stale';

    private const CLAVE_RACHA_AVISADA = 'monitoreo:nginx:racha-avisada';

    private const PUBLICO_CRIT = 'nginx registró errores críticos ([crit]).';

    private const PUBLICO_STALE = 'nginx lleva 5 minutos sirviendo copias viejas (STALE): '
        .'PHP puede estar caído o lento.';

    protected $signature = 'monitoreo:nginx';

    protected $description = 'Vigila nginx: errores [crit] y copias STALE servidas durante 5 minutos seguidos.';

    public function handle(AvisoPorIncidencia $aviso): int
    {
        $directorio = (string) config('monitoreo.nginx.registros');
        if (! is_dir($directorio)) {
            $this->warn("nginx: no está montado {$directorio}; no hay nada que vigilar.");

            return self::SUCCESS;
        }
        $senales = [];

        $criticas = array_values(array_filter(
            $this->lineasNuevas($directorio.'/crit.log'),
            fn (string $l): bool => str_contains($l, '[crit]'),
        ));
        if ($criticas !== []) {
            $senales[] = [
                'publico' => self::PUBLICO_CRIT,
                'detalle' => count($criticas).' línea(s) [crit] nueva(s): '.$criticas[count($criticas) - 1],
            ];
        }

        if ($this->rachaDeStale($this->lineasNuevas($directorio.'/stale.log'))) {
            $senales[] = [
                'publico' => self::PUBLICO_STALE,
                'detalle' => 'Copias STALE en cada uno de los últimos '.self::MINUTOS_DE_RACHA.' minutos completos.',
            ];
        }

        if ($senales === []) {
            $this->info('nginx: sin novedades.');

            return self::SUCCESS;
        }

        foreach ($senales as $senal) {
            $this->error($senal['detalle']);
            Log::error('monitoreo:nginx '.$senal['detalle']);
        }

        try {
            $aviso->avisar(array_column($senales, 'publico'), CanalDeAviso::nginx());
        } catch (Throwable $e) {
            // Frontera del aviso, como en monitoreo:redis: cualquier fallo del canal deja su línea.
            $this->error('No se pudo avisar por GitHub: '.$e->getMessage());
            Log::error('monitoreo:nginx no se pudo avisar por GitHub: '.$e->getMessage());
        }

        return self::FAILURE;
    }

    /**
     * Líneas añadidas al archivo desde la corrida anterior; si el archivo encogió (nginx lo vació al arrancar), todas.
     *
     * @param  string  $archivo  Ruta del registro; si no existe todavía, no hay líneas.
     * @return list<string>
     */
    private function lineasNuevas(string $archivo): array
    {
        if (! is_file($archivo) || ! is_readable($archivo)) {
            return [];
        }

        clearstatcache(true, $archivo);
        $tamano = (int) filesize($archivo);
        $clave = self::CLAVE_POSICION.basename($archivo);
        $posicion = (int) $this->estado()->get($clave, 0);
        if ($tamano < $posicion) {
            $posicion = 0;
        }

        $nuevo = (string) file_get_contents($archivo, false, null, $posicion);
        // Solo se avanza hasta el último salto de línea: una línea a medio escribir se lee en la corrida siguiente.
        $completo = (int) strrpos($nuevo, "\n");
        if (! str_contains($nuevo, "\n")) {
            return [];
        }
        $this->estado()->forever($clave, $posicion + $completo + 1);

        $lineas = explode("\n", substr($nuevo, 0, $completo));

        return array_values(array_filter($lineas, fn (string $l): bool => $l !== ''));
    }

    /**
     * ¿Hubo copias STALE en cada uno de los últimos 5 minutos completos, y esta racha no se avisó todavía?
     *
     * @param  list<string>  $lineas  Líneas nuevas de `stale.log`, que empiezan por `$time_iso8601`.
     */
    private function rachaDeStale(array $lineas): bool
    {
        $minutos = (array) $this->estado()->get(self::CLAVE_MINUTOS_STALE, []);
        foreach ($lineas as $linea) {
            $hora = strtok($linea, ' ');
            if ($hora === false) {
                continue;
            }
            try {
                $minutos[] = Carbon::parse($hora)->setTimezone('UTC')->format('Y-m-d H:i');
            } catch (Throwable) {
                continue;
            }
        }

        $ahora = Carbon::now()->setTimezone('UTC')->startOfMinute();
        $limite = $ahora->copy()->subMinutes(self::MINUTOS_RECORDADOS)->format('Y-m-d H:i');
        $vigentes = array_filter($minutos, fn (mixed $m): bool => is_string($m) && $m >= $limite);
        $minutos = array_values(array_unique($vigentes));
        $this->estado()->forever(self::CLAVE_MINUTOS_STALE, $minutos);

        $ultimos = array_map(
            fn (int $atras): string => $ahora->copy()->subMinutes($atras)->format('Y-m-d H:i'),
            range(1, self::MINUTOS_DE_RACHA),
        );
        $hayRacha = array_diff($ultimos, $minutos) === [];

        if (! $hayRacha) {
            // Un minuto completo sin copias viejas cierra la racha: la siguiente vuelve a avisar.
            if (! in_array($ultimos[0], $minutos, true)) {
                $this->estado()->forget(self::CLAVE_RACHA_AVISADA);
            }

            return false;
        }

        return $this->estado()->add(self::CLAVE_RACHA_AVISADA, 1, now()->addDay());
    }

    /** Almacén del estado entre corridas (posiciones, minutos con copias viejas, racha avisada); no es Redis. */
    private function estado(): Repository
    {
        return Cache::store((string) config('monitoreo.nginx.almacen'));
    }
}
