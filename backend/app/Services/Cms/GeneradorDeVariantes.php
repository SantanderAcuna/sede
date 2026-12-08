<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Services\Cms\GeneradorDeVariantesInterface;
use App\Support\Cms\VarianteDeImagen;
use GdImage;

/**
 * Genera las variantes de una imagen con GD, en tres anchos y en WebP.
 *
 * GD decodifica la imagen entera en memoria (unos 4 bytes por píxel), así que las imágenes de más de {@see self::MAXIMO_DE_PIXELES} se
 * sirven con su original en vez de arriesgar el límite de memoria de PHP. Un GIF puede estar animado y GD solo conserva un cuadro: tampoco
 * se procesa.
 */
final class GeneradorDeVariantes implements GeneradorDeVariantesInterface
{
    /** Anchos de las variantes, de menor a mayor: móvil, tableta y escritorio. */
    private const ANCHOS = [320, 768, 1280];

    /** Calidad de WebP: buena para fotografías sin pesar de más. */
    private const CALIDAD = 80;

    /** Tope de píxeles (ancho por alto) que se decodifican: unos 160 MB en memoria. */
    private const MAXIMO_DE_PIXELES = 40_000_000;

    private const FORMATOS_PROCESABLES = ['image/png', 'image/jpeg', 'image/webp'];

    /**
     * {@inheritDoc}
     */
    public function generar(string $contenido, string $mime, int $ancho, int $alto): array
    {
        if (! $this->sePuedeProcesar($mime, $ancho, $alto)) {
            return [];
        }
        $anchos = array_values(array_filter(self::ANCHOS, static fn (int $candidato): bool => $candidato < $ancho));
        if ($anchos === []) {
            return [];
        }

        $original = @imagecreatefromstring($contenido);
        if (! $original instanceof GdImage) {
            return [];
        }

        $variantes = [];
        foreach ($anchos as $anchoDeVariante) {
            $variante = $this->reducir($original, $anchoDeVariante);
            if ($variante !== null) {
                $variantes[] = $variante;
            }
        }

        return $variantes;
    }

    private function sePuedeProcesar(string $mime, int $ancho, int $alto): bool
    {
        return in_array($mime, self::FORMATOS_PROCESABLES, true)
            && $ancho > 0
            && $alto > 0
            && $ancho * $alto <= self::MAXIMO_DE_PIXELES
            && function_exists('imagewebp');
    }

    /** Una copia del original al ancho dado, o `null` si GD no pudo crearla. */
    private function reducir(GdImage $original, int $ancho): ?VarianteDeImagen
    {
        $anchoOriginal = max(1, imagesx($original));
        $alto = max(1, (int) round(imagesy($original) * $ancho / $anchoOriginal));

        $reducida = imagecreatetruecolor(max(1, $ancho), $alto);
        imagealphablending($reducida, false);
        imagesavealpha($reducida, true);
        imagefill($reducida, 0, 0, (int) imagecolorallocatealpha($reducida, 0, 0, 0, 127));
        imagecopyresampled($reducida, $original, 0, 0, 0, 0, $ancho, $alto, $anchoOriginal, imagesy($original));

        ob_start();
        $codificada = imagewebp($reducida, null, self::CALIDAD);
        $bytes = (string) ob_get_clean();

        return $codificada && $bytes !== '' ? new VarianteDeImagen($ancho.'w', $ancho, $alto, 'webp', $bytes) : null;
    }
}
