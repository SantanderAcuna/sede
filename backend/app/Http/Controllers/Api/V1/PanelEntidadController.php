<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarEntidadPanelRequest;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Requests\RetirarCatalogoRequest;
use App\Http\Resources\EntidadPanelResource;
use App\Models\Entidad;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Las entidades de la sede desde el panel: la raíz y sus entes adscritos.
 *
 * @tags Panel · Entidades
 */
final class PanelEntidadController extends Controller
{
    /**
     * @operationId panelListarEntidades
     */
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        $pagina = Entidad::query()
            ->orderByRaw('entidad_padre_id NULLS FIRST')
            ->orderBy('nombre')
            ->paginate((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(EntidadPanelResource::collection($pagina), $pagina);
    }

    /**
     * @operationId panelCrearEntidad
     */
    public function store(GuardarEntidadPanelRequest $peticion): JsonResponse
    {
        $entidad = Entidad::create($peticion->validated());
        Huella::deSesion('creado', 'entidad', $entidad->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::created(new EntidadPanelResource($entidad), 'Entidad creada.');
    }

    /**
     * @operationId panelActualizarEntidad
     */
    public function update(GuardarEntidadPanelRequest $peticion, Entidad $entidad): JsonResponse
    {
        $antes = $entidad->getAttributes();
        $entidad->update($peticion->validated());
        Huella::deSesion('actualizado', 'entidad', $entidad->id, ['campos' => Huella::diferencias($antes, $entidad->getAttributes())]);

        return ApiResponse::ok(new EntidadPanelResource($entidad->fresh() ?? $entidad), 'Entidad actualizada.');
    }

    /**
     * @operationId panelRetirarEntidad
     */
    public function destroy(RetirarCatalogoRequest $peticion, Entidad $entidad): JsonResponse
    {
        $entidad->update(['retirado_en' => now(), 'motivo_retiro' => $peticion->validated('motivo_retiro')]);
        Huella::deSesion('retirado', 'entidad', $entidad->id, ['campos' => ['retirado_en', 'motivo_retiro']]);

        return ApiResponse::ok(new EntidadPanelResource($entidad->fresh() ?? $entidad), 'Entidad retirada.');
    }
}
