<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\CatalogoPublicoServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Resources\DependenciaResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Las dependencias públicas de la entidad. Alimentan el selector del formulario de petición.
 *
 * @tags Dependencias
 */
final class DependenciaPublicaController extends Controller
{
    public function __construct(
        private readonly CatalogoPublicoServiceInterface $catalogo,
    ) {}

    /**
     * @operationId listarDependenciasPublicas
     */
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        $pagina = $this->catalogo->dependencias((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(DependenciaResource::collection($pagina), $pagina);
    }
}
