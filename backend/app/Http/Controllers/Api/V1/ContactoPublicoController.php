<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\CatalogoPublicoServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Resources\ContactoResource;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Los canales de contacto públicos de la entidad.
 *
 * @tags Contactos
 */
final class ContactoPublicoController extends Controller
{
    public function __construct(
        private readonly CatalogoPublicoServiceInterface $catalogo,
    ) {}

    /**
     * @operationId listarContactosPublicos
     */
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        $pagina = $this->catalogo->contactos((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(ContactoResource::collection($pagina), $pagina);
    }
}
