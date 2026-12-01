<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\PqrsdServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\RadicarPqrsdRequest;
use App\Http\Resources\PqrsdRadicacionResource;
use App\Http\Resources\PqrsdSeguimientoResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Radicación y seguimiento público de PQRSD.
 *
 * @tags PQRSD
 */
final class PqrsdController extends Controller
{
    public function __construct(private readonly PqrsdServiceInterface $pqrsd) {}

    /**
     * Radica una solicitud y devuelve el acuse de recibo con el radicado y el código de seguimiento.
     *
     * @operationId radicarPqrsd
     */
    public function radicar(RadicarPqrsdRequest $peticion): JsonResponse
    {
        $solicitud = $this->pqrsd->radicar($peticion->datos(), $peticion->anexos(), (string) $peticion->ip());

        return ApiResponse::created(
            (new PqrsdRadicacionResource($solicitud))->resolve(),
            'Su solicitud fue radicada. Guarde el código de seguimiento.',
        );
    }

    /**
     * El estado y las fechas de una solicitud, por su código de seguimiento. Nunca datos personales.
     *
     * @operationId consultarSeguimientoPqrsd
     */
    public function seguimiento(string $codigo): JsonResponse
    {
        return ApiResponse::objeto(new PqrsdSeguimientoResource($this->pqrsd->seguimiento($codigo)));
    }
}
