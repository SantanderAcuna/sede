<?php

declare(strict_types=1);

namespace App\Contracts\Services\Acc;

/** Lo que la sede muestra de la evaluación de accesibilidad. */
interface EvaluacionPublicaServiceInterface
{
    /**
     * El resumen, los criterios con su estado y el certificado vigente.
     *
     * Un criterio sin evaluación sale como `sin_evaluar`: la sede no declara cumplimiento de lo que nadie ha comprobado.
     *
     * @return array{
     *     resumen: array{total: int, evaluados: int, cumplen: int, no_cumplen: int, ultima_evaluacion: string|null},
     *     criterios: list<array<string, mixed>>,
     *     certificado: array<string, mixed>|null
     * }
     */
    public function resumen(): array;
}
