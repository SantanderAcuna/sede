<?php

declare(strict_types=1);

namespace App\Support\Api;

use Illuminate\Database\QueryException;

/**
 * Reconoce el fallo de la base cuando un identificador de la dirección no es un uuid.
 *
 * PostgreSQL rechaza `undefined` o `abc` como `uuid` (SQLSTATE 22P02, «invalid input syntax for type uuid») y, si la ruta
 * no lo descartó antes, la consulta explota. Es un error de quien llama, no un defecto del servidor: la API lo responde
 * como «no existe» (404) y no lo registra como error. Solo cuenta este caso; cualquier otro error de base sigue su camino.
 */
final class UuidMalFormado
{
    private const SQLSTATE_TEXTO_INVALIDO = '22P02';

    /**
     * @param  QueryException  $excepcion  El fallo de la consulta.
     * @return bool `true` solo si el fallo es un uuid con forma inválida.
     */
    public static function es(QueryException $excepcion): bool
    {
        return ($excepcion->errorInfo[0] ?? null) === self::SQLSTATE_TEXTO_INVALIDO
            && str_contains($excepcion->getMessage(), 'type uuid');
    }
}
