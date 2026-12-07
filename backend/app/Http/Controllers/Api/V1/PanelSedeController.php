<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\CatalogoAdminServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarSedeRequest;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Requests\RetirarCatalogoRequest;
use App\Http\Resources\SedeResource;
use App\Models\Sede;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Gestión de sedes desde el panel. Cada acción exige su permiso (ver Policies).
 *
 * @tags Panel · Catálogos
 */
final class PanelSedeController extends Controller
{
    public function __construct(
        private readonly CatalogoAdminServiceInterface $catalogo,
    ) {}

    /**
     * @operationId panelListarSedes
     */
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        $pagina = $this->catalogo->sedes((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(SedeResource::collection($pagina), $pagina);
    }

    /**
     * @operationId panelCrearSede
     */
    public function store(GuardarSedeRequest $peticion): JsonResponse
    {
        $registro = $this->catalogo->crearSede($peticion->validated());

        return ApiResponse::created(new SedeResource($registro), 'Sede creado.');
    }

    /**
     * @operationId panelRetirarSede
     */
    public function destroy(RetirarCatalogoRequest $peticion, Sede $sede): JsonResponse
    {
        $registro = $this->catalogo->retirarSede($sede, $peticion->validated('motivo_retiro'));

        return ApiResponse::ok(new SedeResource($registro), 'Sede retirado.');
    }

    /**
     * @operationId panelActualizarSede
     */
    public function update(GuardarSedeRequest $peticion, Sede $sede): JsonResponse
    {
        $registro = $this->catalogo->actualizarSede($sede, $peticion->validated());

        return ApiResponse::ok(new SedeResource($registro), 'Sede actualizado.');
    }
}
