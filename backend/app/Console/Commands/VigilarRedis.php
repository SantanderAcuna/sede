<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Monitoreo\AvisoPorIncidencia;
use App\Services\Monitoreo\CanalDeAviso;
use App\Services\Monitoreo\LectorRedis;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * DISP-01, señales internas de Redis (ADR-0009). Solo LEE Redis; no corrige nada.
 *
 *  1. `sitio:*` ocupa más del umbral de `maxmemory` (se avisa como mucho una vez cada 6 h: es una condición, no un evento);
 *  2. `evicted_keys` creció desde la corrida anterior (la primera solo toma la medida; si el contador baja, Redis se reinició);
 *  3. el usuario ACL `sitio` sumó rechazos en `ACL LOG` desde la corrida anterior (la primera solo toma la medida).
 *
 * Avisa con UNA incidencia de GitHub por corrida con todas las señales (AvisoPorIncidencia; no hay SMTP, D4); siempre
 * deja el error en el registro y termina con error, también si el aviso no se pudo enviar. Las medidas anteriores
 * viven en la caché: si se pierden, se vuelve a tomar la medida y no se inventa un aumento.
 */
final class VigilarRedis extends Command
{
    private const CLAVE_EXPULSADAS = 'monitoreo:redis:expulsadas';

    private const CLAVE_RECHAZOS = 'monitoreo:redis:rechazos';

    private const CLAVE_MEMORIA = 'monitoreo:redis:aviso-memoria';

    // Lo que dice el aviso PÚBLICO de cada señal (el repositorio es público, decisión de José del 2026-11-29): el tipo
    // de señal y nada más. Las cifras y los mensajes de error se quedan en el registro del servidor.
    private const PUBLICO_MEMORIA = 'Presión de memoria: la memoria de las claves sitio:* pasó el umbral.';

    private const PUBLICO_EXPULSADAS = 'Redis expulsó claves (sesiones, caché o copias del sitio).';

    private const PUBLICO_RECHAZOS = 'Hay rechazos nuevos del usuario ACL sitio.';

    private const PUBLICO_SIN_LECTURA = 'No se pudo leer Redis.';

    protected $signature = 'monitoreo:redis';

    protected $description = 'Vigila Redis: memoria de sitio:*, claves expulsadas y rechazos ACL del usuario sitio.';

    public function handle(LectorRedis $lector, AvisoPorIncidencia $aviso): int
    {
        try {
            $senales = $this->senales($lector);
        } catch (Throwable $e) {
            $senales = [['publico' => self::PUBLICO_SIN_LECTURA, 'detalle' => 'No se pudo leer Redis: '.$e->getMessage()]];
        }

        if ($senales === []) {
            $this->info('Redis: sin novedades.');

            return self::SUCCESS;
        }

        foreach ($senales as $senal) {
            $this->error($senal['detalle']);
            Log::error('monitoreo:redis '.$senal['detalle']);
        }

        $this->avisar($aviso, array_column($senales, 'publico'));

        return self::FAILURE;
    }

    /**
     * Señales de esta corrida: cada una con su texto público (para la incidencia) y su detalle (para el registro).
     *
     * @return list<array{publico: string, detalle: string}>
     */
    private function senales(LectorRedis $lector): array
    {
        $senales = [];

        $maxima = $lector->memoriaMaxima();
        $sitio = $lector->bytesClavesSitio();
        $umbral = (float) config('monitoreo.umbral_sitio');
        if ($maxima > 0 && $sitio > $maxima * $umbral && $this->primeraVez(self::CLAVE_MEMORIA)) {
            $senales[] = ['publico' => self::PUBLICO_MEMORIA, 'detalle' => sprintf(
                'Las claves sitio:* ocupan %s (%.1f %% de maxmemory %s); el umbral es %.0f %%.',
                $this->mib($sitio), $sitio / $maxima * 100, $this->mib($maxima), $umbral * 100,
            )];
        }

        $expulsadas = $lector->expulsadas();
        $antes = Cache::get(self::CLAVE_EXPULSADAS);
        Cache::forever(self::CLAVE_EXPULSADAS, $expulsadas);
        if (is_int($antes) && $expulsadas > $antes) {
            $senales[] = ['publico' => self::PUBLICO_EXPULSADAS, 'detalle' => sprintf(
                'evicted_keys subió de %d a %d: Redis expulsó claves (sesiones, caché o copias del sitio).', $antes, $expulsadas,
            )];
        }

        $usuario = (string) config('monitoreo.usuario_acl');
        $rechazos = $lector->rechazosDelUsuario($usuario);
        $visto = Cache::get(self::CLAVE_RECHAZOS);
        Cache::forever(self::CLAVE_RECHAZOS, $rechazos);
        if (is_int($visto) && $rechazos > $visto) {
            $senales[] = ['publico' => self::PUBLICO_RECHAZOS, 'detalle' => sprintf(
                'ACL LOG: el usuario %s suma %d rechazo(s) nuevo(s) (de %d a %d).', $usuario, $rechazos - $visto, $visto, $rechazos,
            )];
        }

        return $senales;
    }

    /**
     * Envía el aviso; si no se puede, lo dice en la consola y en el registro (el comando ya termina con error).
     *
     * @param  list<string>  $senales  El texto público de cada señal de esta corrida.
     */
    private function avisar(AvisoPorIncidencia $aviso, array $senales): void
    {
        try {
            $aviso->avisar($senales, CanalDeAviso::redis());
        } catch (Throwable $e) {
            // Frontera del aviso: cualquier fallo del canal, previsto (AvisoNoEnviado) o no, deja su línea; el comando
            // ya termina con error por las señales.
            $this->error('No se pudo avisar por GitHub: '.$e->getMessage());
            Log::error('monitoreo:redis no se pudo avisar por GitHub: '.$e->getMessage());
        }
    }

    /** true la primera vez en 6 h; si la caché falla, avisa (mejor repetir que callar). */
    private function primeraVez(string $clave): bool
    {
        try {
            return Cache::add($clave, 1, now()->addHours(6));
        } catch (Throwable) {
            return true;
        }
    }

    private function mib(int $bytes): string
    {
        return number_format($bytes / 1048576, 1, ',', '.').' MiB';
    }
}
