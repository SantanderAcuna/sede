<?php

declare(strict_types=1);

namespace App\Support\Rutas;

/**
 * Registro de rutas públicas del sitio.
 *
 * El archivo `resources/rutas-publicas.json` se genera desde
 * `sitio/app/config/sitemap.ts`; una prueba del sitio comprueba que no divergan.
 * El backend lo usa para rechazar menús que apunten a una ruta inexistente.
 */
final class RegistroRutasPublicas
{
    /** @return list<string> */
    public static function todas(): array
    {
        $ruta = resource_path('rutas-publicas.json');
        if (! is_file($ruta)) {
            return [];
        }

        $contenido = file_get_contents($ruta);
        $datos = $contenido === false ? null : json_decode($contenido, true);

        return is_array($datos) ? array_values(array_filter($datos, 'is_string')) : [];
    }

    public static function existe(string $ruta): bool
    {
        $normalizada = $ruta === '/' ? '/' : rtrim($ruta, '/');

        return in_array($normalizada, self::todas(), true);
    }

    /** @return list<string> */
    public static function sugerencias(): array
    {
        return self::todas();
    }
}
