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
     * El servidor traduce el mensaje según su `lc_messages` («type uuid», «tipo uuid», «Typ uuid»), pero el nombre del tipo
     * no se traduce y va precedido de la palabra «tipo» en el idioma del servidor. Exigir esa palabra evita confundir
     * un valor que dice «uuid» con otro tipo (`… para tipo integer: «uuid»`).
     */
    private const PALABRA_TIPO_Y_NOMBRE = '/\b(?:type|tipo|typ)\s+uuid\b/iu';

    /**
     * @param  QueryException  $excepcion  El fallo de la consulta.
     * @return bool `true` solo si el fallo es un uuid con forma inválida, sea cual sea el idioma del servidor.
     */
    public static function es(QueryException $excepcion): bool
    {
        return ($excepcion->errorInfo[0] ?? null) === self::SQLSTATE_TEXTO_INVALIDO
            && preg_match(self::PALABRA_TIPO_Y_NOMBRE, $excepcion->getMessage()) === 1;
    }
}
