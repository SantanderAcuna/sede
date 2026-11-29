<?php

declare(strict_types=1);

namespace App\Services\Monitoreo;

/**
 * A qué incidencia de GitHub va el aviso de un comando de monitoreo: etiqueta, título y comando que lo firma.
 *
 * Cada comando (`monitoreo:redis`, `monitoreo:nginx`) tiene su canal, para que sus incidencias no se mezclen: una
 * incidencia abierta de Redis no recibe los avisos de nginx, ni al revés.
 */
final readonly class CanalDeAviso
{
    /**
     * @param  string  $etiqueta  Etiqueta de GitHub que agrupa las incidencias del comando; se crea si falta.
     * @param  string  $titulo  Título de la incidencia que se abre cuando no hay una abierta.
     * @param  string  $descripcion  Descripción de la etiqueta.
     * @param  string  $comando  Nombre del comando, para el cuerpo y para buscar sus líneas en el registro.
     */
    public function __construct(
        public string $etiqueta,
        public string $titulo,
        public string $descripcion,
        public string $comando,
    ) {}

    /** Canal de `monitoreo:redis`: señales internas de Redis (ADR-0009). */
    public static function redis(): self
    {
        return new self(
            'alerta-redis',
            'Redis: señales internas de monitoreo:redis',
            'Señal interna de Redis (monitoreo:redis, DISP-01)',
            'monitoreo:redis',
        );
    }

    /** Canal de `monitoreo:nginx`: errores críticos y copias viejas de la caché de nginx (ADR-0010). */
    public static function nginx(): self
    {
        return new self(
            'alerta-nginx',
            'nginx: señales internas de monitoreo:nginx',
            'Señal interna de nginx (monitoreo:nginx, DISP-01)',
            'monitoreo:nginx',
        );
    }
}
