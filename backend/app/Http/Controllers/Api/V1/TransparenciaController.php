<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\TransparenciaServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\BuscarTransparenciaRequest;
use App\Http\Resources\TransparenciaDocumentoResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Los dos primeros endpoints públicos de transparencia.
 *
 * El controlador solo valida, delega y envuelve; las reglas están en el servicio y el acceso al
 * menú en el repositorio.
 */
final class TransparenciaController extends Controller
{
    public function __construct(private readonly TransparenciaServiceInterface $transparencia) {}

    /**
     * Las 10 subsecciones obligatorias, en el orden de la matriz ITA.
     */
    public function subsecciones(): JsonResponse
    {
        return ApiResponse::ok($this->transparencia->subsecciones());
    }

    /**
     * Búsqueda en el contenido indexado; el filtro `subseccion` lo resuelve el servicio.
     */
    public function buscar(BuscarTransparenciaRequest $peticion): JsonResponse
    {
        $texto = $peticion->texto();
        $pagina = $this->transparencia->buscar(
            $texto,
            $peticion->subseccion(),
            $peticion->pagina(),
            $peticion->porPagina(),
        );

        return ApiResponse::coleccion(
            TransparenciaDocumentoResource::collection($pagina),
            $pagina,
            ['termino' => $texto],
        );
    }
}
