<?php

declare(strict_types=1);

namespace App\Support\Imagenes;

use App\Exceptions\ImagenNoDecodificable;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Vuelve a dibujar una imagen subida: se decodifica a píxeles y se codifica de nuevo.
 *
 * Lo que no son píxeles —EXIF/GPS, comentarios, bytes añadidos al final, un PHP
 * pegado tras un PNG válido— no sobrevive al viaje. El formato de salida es el mismo
 * de entrada (PNG, JPG o WEBP), decidido por el CONTENIDO y no por el nombre.
 */
final class RecodificadorDeImagen
{
    /**
     * Devuelve la imagen vuelta a dibujar, en un archivo temporal que quien lo recibe debe borrar.
     *
     * @param  UploadedFile  $archivo  Imagen subida (PNG, JPG o WebP ya validada por tipo).
     * @return UploadedFile El mismo formato, sin metadatos ni bytes que no sean píxeles.
     *
     * @throws ImagenNoDecodificable Si GD no puede leer sus píxeles: un WebP animado o un archivo dañado.
     * @throws InvalidArgumentException Si el contenido no es una imagen o su formato no está permitido.
     */
    public function recodificar(UploadedFile $archivo): UploadedFile
    {
        $contenido = (string) $archivo->getContent();
        $info = @getimagesizefromstring($contenido);

        if ($info === false) {
            throw new InvalidArgumentException('El archivo no es una imagen válida.');
        }

        if ($info[2] === IMAGETYPE_WEBP && AdaptadorDeBanner::esWebpAnimado($contenido)) {
            throw new ImagenNoDecodificable;
        }

        $origen = @imagecreatefromstring($contenido);
        if ($origen === false) {
            throw new ImagenNoDecodificable;
        }

        [$formato, $extension] = match ($info[2]) {
            IMAGETYPE_PNG => ['png', 'png'],
            IMAGETYPE_JPEG => ['jpg', 'jpg'],
            IMAGETYPE_WEBP => ['webp', 'webp'],
            default => throw new InvalidArgumentException('Formato de imagen no permitido.'),
        };

        if ($formato === 'png' || $formato === 'webp') {
            imagealphablending($origen, false);
            imagesavealpha($origen, true);
        }

        ob_start();
        match ($formato) {
            'png' => imagepng($origen, null, 6),
            'jpg' => imagejpeg($origen, null, 85),
            'webp' => imagewebp($origen, null, 82),
        };
        $salida = (string) ob_get_clean();

        $ruta = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($ruta, $salida);

        return new UploadedFile($ruta, 'imagen.'.$extension, null, null, true);
    }
}
