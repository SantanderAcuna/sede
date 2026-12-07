<?php

declare(strict_types=1);

namespace App\Support\Imagenes;

use App\Models\FileMedia;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Las medidas de la imagen de una diapositiva de la portada.
 *
 * La franja del sitio es apaisada y de tamaño fijo (el Kit UI pide un tamaño unificado para todas las
 * imágenes del carrusel). Lo que se sube se adapta a ella sin recortarse (`AdaptadorDeBanner`); aquí
 * están las medidas, el aviso para las imágenes guardadas antes de la adaptación y el tope de píxeles
 * que se puede procesar. Es la única definición: el adaptador, la petición, el recurso del panel y los
 * tests leen estas constantes.
 */
final class MedidasDeBanner
{
    /** Ancho de la franja de escritorio, en píxeles (la medida de referencia). */
    public const ANCHO = 1920;

    /** Alto de la franja de escritorio, en píxeles (proporción 1920 × 667 = 2,88:1). */
    public const ALTO = 667;

    /** Tolerancia de proporción (ancho ÷ alto) para dar por adaptada una imagen ya guardada. */
    public const TOLERANCIA_DE_PROPORCION = 0.02;

    /** Tope de píxeles (ancho × alto) que se procesan: una imagen mayor agotaría la memoria al decodificarla. */
    public const MAX_PIXELES = 40_000_000;

    /** Medidas sugeridas en los mensajes. */
    public const EJEMPLO = '1920 × 667';

    /**
     * Dice si una imagen ya guardada quedó fuera de la franja, o nada si tiene su medida.
     *
     * Toda imagen subida ahora se adapta (`AdaptadorDeBanner`) y queda en 1920 × 667. Solo las guardadas
     * antes de la adaptación pueden tener otra forma; el sitio las muestra tal cual y el panel invita a
     * volver a subirlas.
     *
     * @param  int  $ancho  Ancho en píxeles, mayor que cero.
     * @param  int  $alto  Alto en píxeles, mayor que cero.
     * @return string|null El aviso, en palabras de quien publica; `null` si cumple o no hay medidas que juzgar.
     */
    public static function avisoDeMedidas(int $ancho, int $alto): ?string
    {
        if ($ancho <= 0 || $alto <= 0) {
            return null;
        }

        $proporcion = $ancho / $alto;
        if (abs($proporcion - self::ANCHO / self::ALTO) <= self::TOLERANCIA_DE_PROPORCION) {
            return null;
        }

        return sprintf(
            'La imagen mide %d × %d px y se subió antes de la adaptación automática: el sitio la muestra tal cual y no llena la franja. Para que se ajuste completa a la franja (%s px), vuelva a subirla.',
            $ancho,
            $alto,
            self::EJEMPLO,
        );
    }

    /**
     * Dice si una imagen tiene tantos píxeles que no se puede procesar con seguridad.
     *
     * @param  int  $ancho  Ancho en píxeles.
     * @param  int  $alto  Alto en píxeles.
     * @return string|null El motivo; `null` si se puede procesar.
     */
    public static function motivoDeExceso(int $ancho, int $alto): ?string
    {
        $pixeles = $ancho * $alto;
        if ($pixeles <= self::MAX_PIXELES) {
            return null;
        }

        return sprintf(
            'La imagen tiene %d × %d px (%d millones de píxeles) y es demasiado grande para procesarla; use una de hasta %d millones de píxeles (por ejemplo 8000 × 5000 px).',
            $ancho,
            $alto,
            (int) round($pixeles / 1_000_000),
            intdiv(self::MAX_PIXELES, 1_000_000),
        );
    }

    /**
     * Ancho y alto de una imagen ya guardada.
     *
     * La tabla de archivos no guarda las medidas, así que se leen del archivo y se recuerdan por su
     * huella (SHA-256): un mismo contenido no se vuelve a abrir en cada consulta del panel.
     *
     * @param  FileMedia  $archivo  Imagen guardada en el disco de archivos.
     * @return array{ancho: int, alto: int}|null Las medidas; `null` si el archivo no se puede leer como imagen.
     */
    public static function de(FileMedia $archivo): ?array
    {
        $clave = 'banner-imagen-medidas:'.($archivo->hash_sha256 ?: $archivo->uuid);

        /** @var array{ancho: int, alto: int}|false $medidas */
        $medidas = Cache::rememberForever($clave, static function () use ($archivo): array|false {
            $disco = Storage::disk($archivo->disk);
            if (! $disco->exists($archivo->path)) {
                return false;
            }

            $datos = @getimagesizefromstring((string) $disco->get($archivo->path));

            return $datos === false ? false : ['ancho' => (int) $datos[0], 'alto' => (int) $datos[1]];
        });

        return $medidas === false ? null : $medidas;
    }
}
