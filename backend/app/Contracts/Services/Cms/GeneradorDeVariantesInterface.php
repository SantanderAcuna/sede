<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\Support\Cms\VarianteDeImagen;

/**
 * Crea las variantes responsivas de una imagen (menos anchas, en WebP) para que el sitio sirva a cada pantalla lo que necesita.
 *
 * Una implementación nunca debe lanzar por una imagen que no sabe procesar: devuelve una lista vacía y el medio se sirve con su
 * original. Tampoco agranda: solo genera anchos menores que el de la imagen.
 */
interface GeneradorDeVariantesInterface
{
    /**
     * @param  string  $contenido  Los bytes de la imagen original.
     * @param  string  $mime  Tipo del original; solo se procesan los formatos que no pueden estar animados.
     * @param  int  $ancho  Ancho del original en píxeles.
     * @param  int  $alto  Alto del original en píxeles.
     * @return list<VarianteDeImagen> De la más pequeña a la más grande; vacía si no se puede o no hace falta generar ninguna.
     */
    public function generar(string $contenido, string $mime, int $ancho, int $alto): array;
}
