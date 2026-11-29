<?php

declare(strict_types=1);

namespace App\Services\Monitoreo;

use App\Exceptions\AvisoNoEnviado;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Avisa de las señales de los comandos de monitoreo con una incidencia de GitHub
 * (D6 de `docs/plan-pendientes-fase-0.md`).
 *
 * Sigue el mismo canal que la sonda de fuera (`.github/workflows/sonda.yml`), que ya funciona sin SMTP: GitHub
 * notifica a quien tiene asignada la incidencia. El orden es el de la sonda:
 *  1. crea la etiqueta del canal (`alerta-redis`, `alerta-nginx`; si ya existe, GitHub responde con error y se
 *     sigue: no dice la documentación que una etiqueta inexistente se cree sola al abrir la incidencia);
 *  2. busca una incidencia abierta con esa etiqueta, sin contar los PR que la lista de GitHub también devuelve;
 *  3. si la hay, comenta en ella; si no, abre una asignada al dueño del repositorio.
 *
 * El token (`MONITOREO_GITHUB_TOKEN`) vive solo en `/etc/sede/<entorno>.secretos.env` (ADR-0019): un token de grano
 * fino con permiso de escritura de Issues sobre este repositorio y nada más.
 */
final class AvisoPorIncidencia
{
    private const API = 'https://api.github.com';

    /** Versión de la API que se pide; GitHub la mantiene hasta el 2028-03-10 y es la que usa por omisión. */
    private const VERSION_API = '2022-11-28';

    private const ESPERA_SEGUNDOS = 10;

    /**
     * Abre o actualiza la incidencia con las señales de esta corrida.
     *
     * @param  list<string>  $senales  El texto público de cada señal de esta corrida.
     * @param  CanalDeAviso  $canal  Etiqueta, título y comando del aviso: cada comando tiene su propia incidencia.
     *
     * @throws AvisoNoEnviado si falta el token o el repositorio, o si GitHub responde con error o no responde.
     */
    public function avisar(array $senales, CanalDeAviso $canal): void
    {
        $token = (string) config('monitoreo.github.token');
        $repositorio = (string) config('monitoreo.github.repositorio');
        if ($token === '' || preg_match('#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repositorio) !== 1) {
            throw AvisoNoEnviado::sinCanal();
        }

        $cliente = $this->cliente($token);
        $base = self::API.'/repos/'.$repositorio;
        $cuerpo = sprintf(
            "%s encontró (%s):\n\n- %s\n\nEl detalle (cifras y mensajes de error) está en el registro del "
            .'servidor, `storage/logs/laravel.log`, en las líneas `%s`: el repositorio es público.',
            $canal->comando,
            now()->format('Y-m-d H:i T'),
            implode("\n- ", $senales),
            $canal->comando,
        );

        try {
            $cliente->post($base.'/labels', [
                'name' => $canal->etiqueta,
                'color' => 'B60205',
                'description' => $canal->descripcion,
            ]);

            $abierta = $this->incidenciaAbierta($cliente, $base, $canal->etiqueta);
            if ($abierta > 0) {
                $this->exigir($cliente->post("{$base}/issues/{$abierta}/comments", ['body' => $cuerpo]), 'comentar');

                return;
            }

            $this->exigir($cliente->post($base.'/issues', [
                'title' => $canal->titulo,
                'body' => $cuerpo,
                'labels' => [$canal->etiqueta],
                'assignees' => [strstr($repositorio, '/', true)],
            ]), 'abrir la incidencia');
        } catch (ConnectionException $e) {
            throw new AvisoNoEnviado('GitHub no respondió: '.$e->getMessage(), 0, $e);
        }
    }

    private function cliente(string $token): PendingRequest
    {
        return Http::withToken($token)
            ->acceptJson()
            ->withHeaders(['Accept' => 'application/vnd.github+json', 'X-GitHub-Api-Version' => self::VERSION_API])
            ->timeout(self::ESPERA_SEGUNDOS);
    }

    /** Número de la incidencia abierta con la etiqueta, o 0 si no hay ninguna. */
    private function incidenciaAbierta(PendingRequest $cliente, string $base, string $etiqueta): int
    {
        $respuesta = $cliente->get($base.'/issues', ['labels' => $etiqueta, 'state' => 'open', 'per_page' => 100]);
        $this->exigir($respuesta, 'buscar la incidencia abierta');

        foreach ((array) $respuesta->json() as $incidencia) {
            if (! is_array($incidencia) || isset($incidencia['pull_request'])) {
                continue;
            }
            if (is_int($incidencia['number'] ?? null)) {
                return $incidencia['number'];
            }
        }

        return 0;
    }

    private function exigir(Response $respuesta, string $operacion): void
    {
        if (! $respuesta->successful()) {
            throw AvisoNoEnviado::porRespuesta($operacion, $respuesta->status());
        }
    }
}
