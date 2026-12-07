<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarHojaVidaRequest;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Resources\HojaVidaPanelResource;
use App\Models\HojaVidaPublicada;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Hojas de vida de aspirantes desde el panel (1.14).
 *
 * @tags Panel · Hojas de vida
 */
final class PanelHojaVidaController extends Controller
{
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        Gate::authorize('viewAny', HojaVidaPublicada::class);
        $pagina = HojaVidaPublicada::query()->with('persona')
            ->when($peticion->query('q') !== null && $peticion->query('q') !== '', fn ($q) => $q->where('cargo_aspirado', 'ilike', '%'.$peticion->query('q').'%'))
            ->orderByDesc('fecha_publicacion')->paginate((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(HojaVidaPanelResource::collection($pagina), $pagina);
    }

    public function show(HojaVidaPublicada $hojaVida): JsonResponse
    {
        Gate::authorize('view', $hojaVida);

        return ApiResponse::ok(new HojaVidaPanelResource($hojaVida->load('persona')));
    }

    public function store(GuardarHojaVidaRequest $peticion): JsonResponse
    {
        Gate::authorize('create', HojaVidaPublicada::class);
        $datos = $peticion->validated();
        unset($datos['publicar']);
        $datos['fecha_publicacion'] = $peticion->boolean('publicar') ? now() : null;
        $hoja = HojaVidaPublicada::create($datos);
        Huella::deSesion('creado', 'hojasvida', $hoja->id, ['campos' => array_keys($datos)]);

        return ApiResponse::created(new HojaVidaPanelResource($hoja->load('persona')), 'Hoja de vida creada.');
    }

    public function update(GuardarHojaVidaRequest $peticion, HojaVidaPublicada $hojaVida): JsonResponse
    {
        Gate::authorize('update', $hojaVida);
        $datos = $peticion->validated();
        unset($datos['publicar']);
        $datos['fecha_publicacion'] = $peticion->boolean('publicar') ? ($hojaVida->fecha_publicacion ?? now()) : null;
        $hojaVida->update($datos);
        Huella::deSesion('actualizado', 'hojasvida', $hojaVida->id, ['campos' => array_keys($datos)]);

        return ApiResponse::ok(new HojaVidaPanelResource($hojaVida->fresh('persona')), 'Hoja de vida actualizada.');
    }

    public function destroy(HojaVidaPublicada $hojaVida): JsonResponse
    {
        Gate::authorize('delete', $hojaVida);
        $hojaVida->update(['fecha_retiro' => now()]);
        Huella::deSesion('retirado', 'hojasvida', $hojaVida->id, ['campos' => ['fecha_retiro']]);

        return ApiResponse::ok(new HojaVidaPanelResource($hojaVida->fresh('persona')), 'Hoja de vida retirada.');
    }
}
