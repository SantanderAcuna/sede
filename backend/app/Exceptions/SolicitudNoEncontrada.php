<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Models\PqrsdSolicitud;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * No hay ninguna solicitud con el código de seguimiento pedido.
 *
 * Extiende `ModelNotFoundException` para que el manejador de errores la responda con el mismo
 * `404` genérico de cualquier recurso ausente: quien consulta no puede distinguir un código
 * inexistente de uno mal escrito, y por tanto no puede usar la consulta para averiguar qué
 * códigos existen. El código pedido no viaja en el mensaje: es un secreto de quien radicó.
 *
 * @extends ModelNotFoundException<PqrsdSolicitud>
 */
final class SolicitudNoEncontrada extends ModelNotFoundException
{
    public static function porCodigo(): self
    {
        $excepcion = new self('No hay ninguna solicitud con el código de seguimiento pedido.');
        $excepcion->setModel(PqrsdSolicitud::class);

        return $excepcion;
    }
}
