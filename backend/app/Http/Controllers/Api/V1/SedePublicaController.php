<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\CatalogoPublicoServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Resources\SedeResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Las sedes físicas de atención con su ubicación y horarios.
 *
 * @tags Sedes
 */
final class SedePublicaController extends Controller
{
    public function __construct(
        private readonly CatalogoPublicoServiceInterface $catalogo,
    ) {}

    /**
     * @operationId listarSedes
     */
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        $pagina = $this->catalogo->sedes((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(SedeResource::collection($pagina), $pagina);
    }
}
