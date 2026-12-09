<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\Acc\EvaluacionPublicaServiceInterface;
use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Lo que la entidad declara sobre la accesibilidad de su sede, público (F7.8).
 *
 * @tags Accesibilidad
 */
final class AccesibilidadPublicaController extends Controller
{
    public function __construct(private readonly EvaluacionPublicaServiceInterface $evaluacion) {}

    /**
     * Estado de cada criterio del Anexo 1 y certificado vigente, sin la persona que evaluó.
     *
     * @operationId obtenerEvaluacionDeAccesibilidad
     */
    public function evaluacion(): JsonResponse
    {
        return ApiResponse::ok($this->evaluacion->resumen());
    }
}
