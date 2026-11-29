# Archivo 0011 (no es el `ADR-0011` del registro): pool de PHP-FPM de 9 workers

> **Estado:** ACEPTADA (tarea T5 de `docs/plan-pendientes-fase-0.md`; decisión de José del 2026-11-29)
> **Fecha:** 2026-11-29
> **Decisor:** José
> **Tags:** php-fpm, capacidad, memoria
> **Pendiente:** confirmar con CAP-01 en un entorno equivalente a producción

## Contexto

El repositorio no configuraba ningún pool de PHP-FPM, así que regía el `www.conf` de la imagen oficial
`php:8.6-fpm-alpine`: `pm = dynamic`, `pm.max_children = 5`. Nadie había elegido ese 5. La verificación de la 0C
lo dejaba como «decisión de producción» pendiente de una prueba de carga.

## Decisión

`pm.max_children = 9`, en `docker/app/php-fpm.d/zz-sede.conf`, que copia `docker/app/Dockerfile`. El resto del pool
(`pm = dynamic`, servidores de arranque y de reserva) sigue con los valores de la imagen.

9 es la fórmula del plan archivado (`docs/archivo/plan.md`, §15.3): límite del contenedor `app` (1,5 GiB,
`compose.yaml`) × 0,75 ÷ `memory_limit` (128 MiB, `docker/app/php.ini`). Con 9, ni con todos los workers a la vez en
`memory_limit` se agota la memoria del contenedor.

## Medición (local, 2026-11-29)

Carga directa a PHP-FPM por FastCGI dentro de `sede-app-1` (sin nginx, con la IP de origen variada para no chocar
con el límite de 300 lecturas por minuto y por IP), 60 s por tanda. La mezcla fue `/api/v1/tramites?per_page=15`,
`/api/v1/entidad`, `/api/v1/noticias`, `/api/v1/politicas` y el PDF/A de `/politicas/terminos-y-condiciones-de-uso.pdf`,
que se genera al momento.

| Workers | Conexiones | Peticiones en 60 s | Memoria privada por worker (pico) | Contenedor |
|---|---|---|---|---|
| 5 | 18 | 2569 | 16,6–22,7 MB | 87 MiB |
| 9 | 18 | 4494 | 16,0–23,8 MB | 106 MiB |

Todas las respuestas fueron 200. Cada worker suma unos 11 MB de archivos mapeados y comparte unos 34 MB de OPcache.

## Consecuencias

- Un 75 % más de peticiones por segundo en local. El equipo de la medición tiene 12 núcleos y el servidor 4 vCPU
  compartidos con PostgreSQL, Redis, nginx y el sitio: allí la mejora será menor. CAP-01 sigue pendiente.
- Lo medido (unos 35 MB por worker) dejaría subir a unos 30, pero una petición fuera de lo normal puede crecer
  hasta 128 MB, y con más de 9 el contenedor podría quedarse sin memoria. Por eso el tope es la fórmula y no la
  medición.
- Si cambian el `mem_limit` de `app` o el `memory_limit`, cambia el tope. `deploy/pruebas/guarda-pool-fpm.sh` lo
  recalcula en cada CI y falla si `pm.max_children` lo supera, o si la imagen deja de copiar el pool.
