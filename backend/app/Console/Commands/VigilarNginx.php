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
 *  1. una línea `[crit]`, `[alert]` o `[emerg]` nueva en `crit.log` (nginx escribe ahí `error_log … crit`: ese nivel
 *     y los peores);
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
 *
 * @phpstan-type Lectura array{archivo: string, clave: string, legible: bool, lineas: list<string>,
 *     marca: array{posicion?: int, inicio?: string}}
 */
final class VigilarNginx extends Command
{
    private const MINUTOS_DE_RACHA = 5;

    /** Minutos de `stale.log` que se recuerdan entre corridas; de sobra para una racha de 5. */
    private const MINUTOS_RECORDADOS = 15;

    /** Bytes de la primera línea que identifican el archivo: si cambian, nginx lo vació y es otro. */
    private const BYTES_PRIMERA_LINEA = 512;

    /** Niveles de nginx que `error_log … crit` deja en `crit.log`. */
    private const NIVELES_CRITICOS = '/\[(?:crit|alert|emerg)\]/';

    private const CLAVE_POSICION = 'monitoreo:nginx:posicion:';

    private const CLAVE_MINUTOS_STALE = 'monitoreo:nginx:minutos-stale';

    private const CLAVE_RACHA_AVISADA = 'monitoreo:nginx:racha-avisada';

    private const PUBLICO_CRIT = 'nginx registró errores críticos ([crit], [alert] o [emerg]).';

    private const PUBLICO_SIN_LECTURA = 'No se pudieron leer los registros de nginx: la vigilancia está ciega.';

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

        $crit = $this->leer($directorio.'/crit.log');
        $stale = $this->leer($directorio.'/stale.log');
        $hayRacha = $this->rachaDeStale($stale['lineas']);
        $senales = $this->senales($crit, $stale, $hayRacha);

        // La posición de `stale.log` se guarda siempre: sus minutos ya quedaron recordados en `rachaDeStale`.
        $this->guardarPosicion($stale);
        if ($senales === []) {
            $this->guardarPosicion($crit);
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
            // Frontera del aviso, como en monitoreo:redis. No se da nada por avisado: ni las líneas [crit] ni la
            // racha. La corrida siguiente lo vuelve a intentar.
            $this->error('No se pudo avisar por GitHub: '.$e->getMessage());
            Log::error('monitoreo:nginx no se pudo avisar por GitHub: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->guardarPosicion($crit);
        if ($hayRacha) {
            $this->estado()->put(self::CLAVE_RACHA_AVISADA, 1, now()->addDay());
        }

        return self::FAILURE;
    }

    /**
     * Señales de esta corrida: cada una con su texto público (para la incidencia) y su detalle (para el registro).
     *
     * @param  Lectura  $crit  Lo nuevo de `crit.log`.
     * @param  Lectura  $stale  Lo nuevo de `stale.log`.
     * @param  bool  $hayRacha  Si hay una racha de copias viejas que todavía no se avisó.
     * @return list<array{publico: string, detalle: string}>
     */
    private function senales(array $crit, array $stale, bool $hayRacha): array
    {
        $senales = [];
        $ilegibles = array_values(array_filter([$crit, $stale], fn (array $l): bool => ! $l['legible']));
        if ($ilegibles !== []) {
            $senales[] = [
                'publico' => self::PUBLICO_SIN_LECTURA,
                'detalle' => 'No se pueden leer: '.implode(', ', array_column($ilegibles, 'archivo')),
            ];
        }

        $criticas = array_values(array_filter($crit['lineas'], fn (string $l): bool => $this->esCritica($l)));
        if ($criticas !== []) {
            $senales[] = [
                'publico' => self::PUBLICO_CRIT,
                'detalle' => count($criticas).' línea(s) [crit] nueva(s): '.$criticas[count($criticas) - 1],
            ];
        }

        if ($hayRacha) {
            $senales[] = [
                'publico' => self::PUBLICO_STALE,
                'detalle' => 'Copias STALE en cada uno de los últimos '.self::MINUTOS_DE_RACHA.' minutos completos.',
            ];
        }

        return $senales;
    }

    /**
     * Líneas completas añadidas al archivo desde la última posición guardada, sin guardar la nueva todavía.
     *
     * Si el archivo es otro (nginx lo vació al arrancar), se lee desde el principio. Se reconoce porque encogió o
     * porque su primera línea ya no es la guardada: tras vaciarse puede volver a crecer más allá de la posición
     * vieja antes de la corrida siguiente.
     *
     * @param  string  $archivo  Ruta del registro; si no existe todavía, no hay líneas.
     * @return Lectura
     */
    private function leer(string $archivo): array
    {
        $clave = self::CLAVE_POSICION.basename($archivo);
        $vacia = ['archivo' => basename($archivo), 'clave' => $clave, 'legible' => true, 'lineas' => [], 'marca' => []];
        if (! is_file($archivo)) {
            return $vacia;
        }
        $flujo = is_readable($archivo) ? @fopen($archivo, 'rb') : false;
        if ($flujo === false) {
            return ['legible' => false] + $vacia;
        }

        try {
            // Solo la primera línea y lo nuevo: durante una caída `stale.log` crece sin parar y no se lee entero.
            $inicio = sha1((string) fgets($flujo, self::BYTES_PRIMERA_LINEA));
            $datos = fstat($flujo);
            if ($datos === false) {
                return ['legible' => false] + $vacia;
            }
            $tamano = $datos['size'];
            $guardada = (array) $this->estado()->get($clave, []);
            $posicion = (int) ($guardada['posicion'] ?? 0);
            if ($tamano < $posicion || ($guardada['inicio'] ?? $inicio) !== $inicio) {
                $posicion = 0;
            }
            fseek($flujo, $posicion);
            $nuevo = (string) stream_get_contents($flujo);
        } finally {
            fclose($flujo);
        }

        // Solo se avanza hasta el último salto de línea: una línea a medio escribir se lee en la corrida siguiente.
        $completo = strrpos($nuevo, "\n");
        if ($completo === false) {
            return $vacia;
        }
        $lineas = explode("\n", substr($nuevo, 0, $completo));

        return [
            'lineas' => array_values(array_filter($lineas, fn (string $l): bool => $l !== '')),
            'marca' => ['posicion' => $posicion + $completo + 1, 'inicio' => $inicio],
        ] + $vacia;
    }

    /**
     * Da por leído lo que devolvió {@see leer()}.
     *
     * @param  Lectura  $lectura  Lectura de esta corrida; sin líneas completas nuevas no cambia nada.
     */
    private function guardarPosicion(array $lectura): void
    {
        if ($lectura['marca'] !== []) {
            $this->estado()->forever($lectura['clave'], $lectura['marca']);
        }
    }

    /**
     * ¿Hubo copias STALE en cada uno de los últimos 5 minutos completos, y esta racha no se avisó todavía?
     *
     * No marca la racha como avisada: eso lo hace {@see handle()} solo si el aviso salió.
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
        if (array_diff($ultimos, $minutos) === []) {
            return ! $this->estado()->has(self::CLAVE_RACHA_AVISADA);
        }

        // Un minuto completo sin copias viejas cierra la racha: la siguiente vuelve a avisar.
        if (! in_array($ultimos[0], $minutos, true)) {
            $this->estado()->forget(self::CLAVE_RACHA_AVISADA);
        }

        return false;
    }

    /** ¿Es una línea de nivel crit o peor (`[crit]`, `[alert]`, `[emerg]`)? Las de menor nivel no son señal. */
    private function esCritica(string $linea): bool
    {
        return preg_match(self::NIVELES_CRITICOS, $linea) === 1;
    }

    /** Almacén del estado entre corridas (posiciones, minutos con copias viejas, racha avisada); no es Redis. */
    private function estado(): Repository
    {
        return Cache::store((string) config('monitoreo.nginx.almacen'));
    }
}
