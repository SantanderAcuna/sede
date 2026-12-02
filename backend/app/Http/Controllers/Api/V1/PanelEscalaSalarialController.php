<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarEscalaRequest;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Requests\RetirarCatalogoRequest;
use App\Http\Resources\EscalaSalarialResource;
use App\Models\EscalaSalarial;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Escalas salariales desde el panel.
 *
 * @tags Panel · Escalas
 */
final class PanelEscalaSalarialController extends Controller
{
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        Gate::authorize('viewAny', EscalaSalarial::class);
        $pagina = EscalaSalarial::query()
            ->when($peticion->query('q') !== null && $peticion->query('q') !== '', fn ($q) => $q->where('codigo', 'ilike', '%'.$peticion->query('q').'%'))
            ->orderBy('codigo')
            ->paginate((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(EscalaSalarialResource::collection($pagina), $pagina);
    }

    public function show(EscalaSalarial $escala): JsonResponse
    {
        Gate::authorize('view', $escala);

        return ApiResponse::ok(new EscalaSalarialResource($escala));
    }

    public function store(GuardarEscalaRequest $peticion): JsonResponse
    {
        Gate::authorize('create', EscalaSalarial::class);
        $escala = EscalaSalarial::create([...$peticion->validated(), 'fecha_publicacion' => $peticion->boolean('publicar') ? now() : null, 'created_by' => Auth::id()]);
        Huella::deSesion('creado', 'escalas', $escala->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::created(new EscalaSalarialResource($escala), 'Escala salarial creada.');
    }

    public function update(GuardarEscalaRequest $peticion, EscalaSalarial $escala): JsonResponse
    {
        Gate::authorize('update', $escala);
        $escala->update([...$peticion->validated(), 'updated_by' => Auth::id()]);
        Huella::deSesion('actualizado', 'escalas', $escala->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok(new EscalaSalarialResource($escala), 'Escala salarial actualizada.');
    }

    public function destroy(RetirarCatalogoRequest $peticion, EscalaSalarial $escala): JsonResponse
    {
        Gate::authorize('delete', $escala);
        $escala->update(['retirado_en' => now(), 'motivo_retiro' => $peticion->validated('motivo_retiro'), 'updated_by' => Auth::id()]);
        Huella::deSesion('retirado', 'escalas', $escala->id, ['campos' => ['retirado_en', 'motivo_retiro']]);

        return ApiResponse::ok(new EscalaSalarialResource($escala), 'Escala salarial retirada.');
    }
}
