<?php

declare(strict_types=1);

/*
| Vigilancia interna de Redis (DISP-01, ADR-0009). Lo lee `php artisan monitoreo:redis`.
|
| `github`: canal de los avisos (D6; no hay SMTP, D4). `token` es un token de grano fino con escritura de Issues
| sobre `repositorio` (`dueño/nombre`), que solo vive en `/etc/sede/<entorno>.secretos.env`. Sin token, o sin
| repositorio, solo queda el registro (el comando igual termina con error).
|
| `umbral_sitio`: fracción de `maxmemory` que pueden ocupar las claves `sitio:*` antes de avisar.
| 10 % es decisión de José (2026-11-25) y una estimación sin datos de la Entidad.
*/
return [
    'github' => [
        'token' => (string) env('MONITOREO_GITHUB_TOKEN', ''),
        'repositorio' => (string) env('MONITOREO_GITHUB_REPOSITORIO', ''),
    ],
    // `registros`: directorio donde el `scheduler` monta, en solo lectura, `crit.log` y `stale.log` de nginx
    // (volumen registros-nginx). `almacen`: dónde guarda `monitoreo:nginx` su estado entre corridas; en disco y
    // no en Redis, para seguir vigilando con Redis caído (ADR-0010).
    'nginx' => [
        'registros' => (string) env('MONITOREO_NGINX_REGISTROS', '/var/log/sede-nginx'),
        'almacen' => 'file',
    ],
    'umbral_sitio' => (float) env('MONITOREO_UMBRAL_SITIO', 0.10),
    'usuario_acl' => 'sitio',
];
