<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Models\DocumentoPublico;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * No hay ningún documento de transparencia público con el slug pedido, o no tiene archivo propio.
 *
 * Extiende `ModelNotFoundException` para que el manejador de errores lo trate como cualquier recurso
 * ausente. El slug viaja en el mensaje de la excepción para quien depura, no en la respuesta: quien recibe el `404` no
 * debe poder distinguir «no existe» de «no está publicado».
 *
 * @extends ModelNotFoundException<DocumentoPublico>
 */
final class DocumentoNoEncontrado extends ModelNotFoundException
{
    public static function porSlug(string $slug): self
    {
        $excepcion = new self(sprintf('No hay ningún documento público con el slug «%s».', $slug));
        $excepcion->setModel(DocumentoPublico::class, [$slug]);

        return $excepcion;
    }
}
