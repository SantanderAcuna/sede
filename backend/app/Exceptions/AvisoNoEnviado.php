<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/**
 * El aviso de `monitoreo:redis` no llegó a GitHub.
 *
 * Es una excepción propia para que el comando distinga «no hay canal configurado» (falta el token o el
 * repositorio, y eso se dice como tal) de «el canal está configurado y falló» (GitHub respondió con error o no
 * respondió). En los dos casos el comando termina con error y lo deja en el registro, pero el mensaje dice cuál.
 */
final class AvisoNoEnviado extends RuntimeException
{
    /**
     * @param  string  $operacion  Qué se intentaba, por ejemplo «abrir la incidencia».
     * @param  int  $estado  Código HTTP que devolvió GitHub.
     */
    public static function porRespuesta(string $operacion, int $estado): self
    {
        return new self(sprintf('GitHub respondió HTTP %d al %s.', $estado, $operacion));
    }

    /** Falta el token o el repositorio: no hay a dónde avisar. */
    public static function sinCanal(): self
    {
        return new self('falta MONITOREO_GITHUB_TOKEN o MONITOREO_GITHUB_REPOSITORIO: el aviso no tiene a dónde ir.');
    }
}
