<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Acc;

use stdClass;

/**
 * Lectura de lo que la entidad publica sobre la accesibilidad de su sede.
 *
 * Una implementación solo puede leer las vistas públicas del esquema `acc`: nunca las tablas, que llevan a la persona
 * evaluadora y los hallazgos todavía no revisados.
 */
interface EvaluacionPublicaRepositoryInterface
{
    /**
     * Cada criterio del Anexo 1 con su última evaluación vigente.
     *
     * @return list<stdClass> Los 32 criterios en orden de código; los que nadie ha evaluado traen `cumple` en `null`.
     */
    public function criterios(): array;

    /**
     * El certificado publicado, sin retirar y vigente, de mayor versión.
     *
     * @return stdClass|null `null` cuando la entidad no tiene un certificado vigente: es la respuesta, no un error.
     */
    public function certificadoVigente(): ?stdClass;
}
