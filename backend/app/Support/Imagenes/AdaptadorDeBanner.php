<?php

declare(strict_types=1);

namespace App\Support\Imagenes;

use App\Exceptions\ImagenNoDecodificable;
use GdImage;
use Illuminate\Http\UploadedFile;

/**
 * Adapta una imagen a la franja de la portada al subirla, sin recortarla.
 *
 * El archivo guardado mide siempre 1920 × 667 (la franja). Qué hace, en este orden:
 *  1. Endereza la foto según su etiqueta EXIF de orientación (las fotos de celular llegan «de lado»).
 *  2. Dibuja el fondo: la propia imagen ampliada hasta cubrir la franja y muy difuminada, así lo que
 *     sobra a los lados o arriba y abajo no queda como una banda vacía.
 *  3. Pone encima la imagen COMPLETA, escalada hasta caber (`contain`) y centrada. Nada se corta ni se
 *     quita: se ven todos sus bordes. Si es más pequeña que la franja se amplía, y quien publica ya
 *     recibió el aviso en el panel de que puede verse borrosa.
 *
 * Conserva el formato (JPEG, PNG o WebP; el resultado es opaco, porque lo transparente se ve sobre el
 * fondo difuminado). Siempre vuelve a dibujar la imagen: lo que no son píxeles (EXIF y GPS, comentarios,
 * bytes añadidos tras el final del archivo, un PHP pegado tras un PNG válido) no sobrevive. Si no se
 * puede decodificar (un WebP animado pasa la validación de tipo, pero GD no lo lee) se rechaza: nunca se
 * guarda una imagen sin volver a dibujarla.
 */
final class AdaptadorDeBanner
{
    /** Posición de la bandera de animación en el fragmento `VP8X` de un WebP (bit 1 del primer byte de banderas). */
    private const BANDERA_ANIMACION = 0x02;

    /** Calidad con que se vuelve a comprimir JPEG y WebP. */
    private const CALIDAD = 88;

    /** Cuántas veces se reduce el fondo antes de difuminarlo: a mayor número, más difuso y más barato. */
    private const REDUCCION_DEL_FONDO = 24;

    /** Pasadas de desenfoque gaussiano sobre el fondo reducido. */
    private const PASADAS_DE_DESENFOQUE = 3;

    /** Píxeles del borde de la miniatura que se descartan tras desenfocarla (el desenfoque los altera). */
    private const BORDE_DESCARTADO = 3;

    /**
     * Dónde y de qué tamaño queda la imagen completa dentro de la franja.
     *
     * @param  int  $ancho  Ancho de la imagen ya enderezada, en píxeles (mayor que cero).
     * @param  int  $alto  Alto de la imagen ya enderezada, en píxeles (mayor que cero).
     * @return array{ancho: int, alto: int, x: int, y: int} Tamaño con que se dibuja y posición de su esquina superior izquierda.
     */
    public static function primerPlano(int $ancho, int $alto): array
    {
        $escala = min(MedidasDeBanner::ANCHO / max(1, $ancho), MedidasDeBanner::ALTO / max(1, $alto));
        $anchoFinal = max(1, min(MedidasDeBanner::ANCHO, (int) round($ancho * $escala)));
        $altoFinal = max(1, min(MedidasDeBanner::ALTO, (int) round($alto * $escala)));

        return [
            'ancho' => $anchoFinal,
            'alto' => $altoFinal,
            'x' => intdiv(MedidasDeBanner::ANCHO - $anchoFinal, 2),
            'y' => intdiv(MedidasDeBanner::ALTO - $altoFinal, 2),
        ];
    }

    /**
     * Devuelve la imagen adaptada a la franja.
     *
     * @param  UploadedFile  $archivo  Imagen elegida por quien publica (PNG, JPG o WebP ya validada).
     * @return UploadedFile El archivo adaptado, en un archivo temporal que quien lo recibe debe borrar tras guardarlo.
     *
     * @throws ImagenNoDecodificable Si GD no puede leer sus píxeles (WebP animado, archivo dañado): guardarla
     *                               tal cual dejaría una imagen sin la medida de la franja y con sus metadatos.
     */
    public static function adaptar(UploadedFile $archivo): UploadedFile
    {
        $bytes = $archivo->getContent();
        $datos = @getimagesizefromstring($bytes);
        if ($datos === false || ! in_array($datos[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new ImagenNoDecodificable;
        }

        if ($datos[2] === IMAGETYPE_WEBP && self::esWebpAnimado($bytes)) {
            throw new ImagenNoDecodificable;
        }

        $origen = @imagecreatefromstring($bytes);
        if ($origen === false) {
            throw new ImagenNoDecodificable;
        }

        $giro = $datos[2] === IMAGETYPE_JPEG ? self::giroSegunExif($bytes) : 0;
        if ($giro !== 0) {
            $girada = imagerotate($origen, $giro, 0);
            if ($girada !== false) {
                $origen = $girada;
            }
        }

        $destino = self::fondoDifuminado($origen);
        $primerPlano = self::primerPlano(imagesx($origen), imagesy($origen));

        imagealphablending($destino, true);
        imagecopyresampled(
            $destino,
            $origen,
            $primerPlano['x'],
            $primerPlano['y'],
            0,
            0,
            $primerPlano['ancho'],
            $primerPlano['alto'],
            imagesx($origen),
            imagesy($origen),
        );

        return self::comoArchivo($destino, $datos[2], $archivo->getClientOriginalName());
    }

    /**
     * Dice si un WebP lleva animación, mirando su cabecera y no lo que GD sepa decodificar.
     *
     * Según la versión de libwebp con la que se compile GD, un WebP animado se rechaza o se lee solo su
     * primer cuadro. Se rechaza siempre, para que el resultado no dependa de la imagen donde corre.
     *
     * @param  string  $bytes  Contenido completo del archivo, ya reconocido como WebP.
     * @return bool `true` si el fragmento `VP8X` activa la bandera de animación; `false` si es un WebP fijo o
     *              si no trae `VP8X` (los WebP fijos simples no lo llevan).
     */
    public static function esWebpAnimado(string $bytes): bool
    {
        if (strlen($bytes) < 21 || substr($bytes, 12, 4) !== 'VP8X') {
            return false;
        }

        return (ord($bytes[20]) & self::BANDERA_ANIMACION) !== 0;
    }

    /**
     * La franja completa rellena con la imagen ampliada hasta cubrirla y muy difuminada.
     *
     * Se reduce primero (24 veces) y se desenfoca la versión pequeña: es mucho más barato que desenfocar
     * 1920 × 667 píxeles y, al volver a ampliarla, el resultado es suave por construcción.
     *
     * @param  GdImage  $origen  Imagen ya enderezada.
     * @return GdImage Lienzo opaco de 1920 × 667.
     */
    private static function fondoDifuminado(GdImage $origen): GdImage
    {
        $ancho = MedidasDeBanner::ANCHO;
        $alto = MedidasDeBanner::ALTO;
        $anchoOrigen = imagesx($origen);
        $altoOrigen = imagesy($origen);

        // Región del origen que cubre la franja (como `cover`): solo se usa para el fondo.
        $escala = max($ancho / max(1, $anchoOrigen), $alto / max(1, $altoOrigen));
        $region = ['ancho' => max(1, (int) round($ancho / $escala)), 'alto' => max(1, (int) round($alto / $escala))];

        $pequeno = imagecreatetruecolor(max(1, intdiv($ancho, self::REDUCCION_DEL_FONDO)), max(1, intdiv($alto, self::REDUCCION_DEL_FONDO)));
        imagefill($pequeno, 0, 0, (int) imagecolorallocate($pequeno, 255, 255, 255));
        imagealphablending($pequeno, true);
        imagecopyresampled(
            $pequeno,
            $origen,
            0,
            0,
            intdiv($anchoOrigen - $region['ancho'], 2),
            intdiv($altoOrigen - $region['alto'], 2),
            imagesx($pequeno),
            imagesy($pequeno),
            $region['ancho'],
            $region['alto'],
        );
        for ($i = 0; $i < self::PASADAS_DE_DESENFOQUE; $i++) {
            imagefilter($pequeno, IMG_FILTER_GAUSSIAN_BLUR);
        }

        // El desenfoque se contamina en los píxeles del borde (no tiene vecinos fuera): se descartan al ampliar.
        $borde = self::BORDE_DESCARTADO;
        $anchoInterior = max(1, imagesx($pequeno) - 2 * $borde);
        $altoInterior = max(1, imagesy($pequeno) - 2 * $borde);
        $interior = imagecrop($pequeno, ['x' => $borde, 'y' => $borde, 'width' => $anchoInterior, 'height' => $altoInterior]);

        // Ampliación bilineal: con `imagecopyresampled` el degradado sale en escalones, y GD rechaza la bicúbica
        // para un aumento tan grande. Si aun así falla, se amplía con `imagecopyresampled`: peor degradado, pero
        // nunca un fondo vacío.
        $lienzo = $interior !== false ? imagescale($interior, $ancho, $alto, IMG_BILINEAR_FIXED) : false;
        if ($lienzo === false) {
            $lienzo = imagecreatetruecolor($ancho, $alto);
            imagecopyresampled($lienzo, $pequeno, 0, 0, $borde, $borde, $ancho, $alto, $anchoInterior, $altoInterior);
        }

        return $lienzo;
    }

    /**
     * Grados que hay que girar (en sentido antihorario, como `imagerotate`) para enderezar un JPEG.
     *
     * @param  string  $bytes  Contenido del JPEG.
     * @return int 0, 90, 180 o 270; 0 si no tiene etiqueta de orientación o no se puede leer.
     */
    private static function giroSegunExif(string $bytes): int
    {
        if (! function_exists('exif_read_data')) {
            return 0;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        $orientacion = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        return match ($orientacion) {
            3 => 180,
            6 => 270,
            8 => 90,
            default => 0,
        };
    }

    /**
     * Guarda la imagen en un archivo temporal y lo presenta como archivo subido.
     *
     * @param  GdImage  $imagen  Imagen ya adaptada.
     * @param  int  $tipo  Uno de `IMAGETYPE_JPEG`, `IMAGETYPE_PNG`, `IMAGETYPE_WEBP`.
     * @param  string  $nombre  Nombre original del archivo, que se conserva.
     */
    private static function comoArchivo(GdImage $imagen, int $tipo, string $nombre): UploadedFile
    {
        $ruta = (string) tempnam(sys_get_temp_dir(), 'banner');

        match ($tipo) {
            IMAGETYPE_PNG => imagepng($imagen, $ruta),
            IMAGETYPE_WEBP => imagewebp($imagen, $ruta, self::CALIDAD),
            default => imagejpeg($imagen, $ruta, self::CALIDAD),
        };

        $mime = match ($tipo) {
            IMAGETYPE_PNG => 'image/png',
            IMAGETYPE_WEBP => 'image/webp',
            default => 'image/jpeg',
        };

        return new UploadedFile($ruta, $nombre, $mime, null, true);
    }
}
