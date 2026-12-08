<?php

declare(strict_types=1);

namespace App\Support\Api;

use App\Models\FileMedia;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Transmite una imagen guardada en disco como respuesta HTTP.
 *
 * Lo comparten la ruta pública de la imagen de una noticia y la del panel: la única
 * diferencia es la política de caché, que decide quien llama.
 */
final class RespuestaDeImagen
{
    public static function desde(FileMedia $imagen, string $cacheControl): Response
    {
        return self::desdeDisco($imagen->disk, $imagen->path, $imagen->mime_type, $imagen->size, $imagen->uuid, $cacheControl);
    }

    /**
     * Transmite un archivo cualquiera de un disco, sea el original o una variante.
     *
     * @param  string  $disco  Nombre del disco de `config/filesystems.php`.
     * @param  string  $ruta  Ruta del archivo dentro del disco; si no existe responde 404.
     * @param  string  $mime  Tipo que se anuncia al navegador.
     * @param  int  $bytes  Tamaño exacto del archivo, para `Content-Length`.
     * @param  string  $identidad  Valor estable de lo que se sirve (un uuid o uuid más sufijo): de él sale el ETag.
     * @param  string  $cacheControl  Política de caché, que decide quien llama.
     */
    public static function desdeDisco(string $disco, string $ruta, string $mime, int $bytes, string $identidad, string $cacheControl): Response
    {
        $almacen = Storage::disk($disco);
        abort_unless($almacen->exists($ruta), 404);

        $flujo = $almacen->readStream($ruta);
        abort_if($flujo === null, 404);

        $respuesta = response()->stream(
            static function () use ($flujo): void {
                fpassthru($flujo);
                fclose($flujo);
            },
            200,
            [
                'Content-Type' => $mime,
                'Content-Length' => (string) $bytes,
                'Cache-Control' => $cacheControl,
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
        $respuesta->setEtag(sha1($identidad));

        return $respuesta;
    }
}
