<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\CatalogoAdminServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarDependenciaRequest;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Requests\RetirarCatalogoRequest;
use App\Http\Resources\DependenciaPanelResource;
use App\Models\Dependencia;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Gestión de dependencias desde el panel. Cada acción exige su permiso (ver Policies).
 *
 * @tags Panel · Catálogos
 */
final class PanelDependenciaController extends Controller
{
    public function __construct(
        private readonly CatalogoAdminServiceInterface $catalogo,
    ) {}

    /**
     * @operationId panelListarDependencias
     */
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        $pagina = $this->catalogo->dependencias((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(DependenciaPanelResource::collection($pagina), $pagina);
    }

    /**
     * @operationId panelObtenerDependencia
     */
    public function show(Dependencia $dependencia): JsonResponse
    {
        return ApiResponse::objeto(new DependenciaPanelResource($dependencia));
    }

    /**
     * @operationId panelCrearDependencia
     */
    public function store(GuardarDependenciaRequest $peticion): JsonResponse
    {
        $registro = $this->catalogo->crearDependencia($peticion->validated());

        return ApiResponse::created(new DependenciaPanelResource($registro), 'Dependencia creado.');
    }

    /**
     * @operationId panelRetirarDependencia
     */
    public function destroy(RetirarCatalogoRequest $peticion, Dependencia $dependencia): JsonResponse
    {
        $registro = $this->catalogo->retirarDependencia($dependencia, $peticion->validated('motivo_retiro'));

        return ApiResponse::ok(new DependenciaPanelResource($registro), 'Dependencia retirado.');
    }

    /**
     * @operationId panelActualizarDependencia
     */
    public function update(GuardarDependenciaRequest $peticion, Dependencia $dependencia): JsonResponse
    {
        $registro = $this->catalogo->actualizarDependencia($dependencia, $peticion->validated());

        return ApiResponse::ok(new DependenciaPanelResource($registro), 'Dependencia actualizado.');
    }
}
