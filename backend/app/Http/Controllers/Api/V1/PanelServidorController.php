<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarServidorRequest;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Requests\RetirarCatalogoRequest;
use App\Http\Resources\ServidorPanelResource;
use App\Models\Persona;
use App\Services\PanelServidorService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Servidores públicos desde el panel.
 *
 * @tags Panel · Servidores
 */
final class PanelServidorController extends Controller
{
    public function __construct(private readonly PanelServidorService $servidores) {}

    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        Gate::authorize('viewAny', Persona::class);
        $pagina = $this->servidores->listar([
            'q' => (string) $peticion->query('q', ''),
            'publicado' => (string) $peticion->query('publicado', ''),
        ], (int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(ServidorPanelResource::collection($pagina), $pagina);
    }

    public function show(Persona $persona): JsonResponse
    {
        Gate::authorize('view', $persona);

        return ApiResponse::ok(new ServidorPanelResource($this->servidores->obtener($persona)));
    }

    public function store(GuardarServidorRequest $peticion): JsonResponse
    {
        Gate::authorize('create', Persona::class);
        $persona = $this->servidores->crear($peticion->validated());

        return ApiResponse::created(new ServidorPanelResource($persona), 'Servidor público creado.');
    }

    public function update(GuardarServidorRequest $peticion, Persona $persona): JsonResponse
    {
        Gate::authorize('update', $persona);
        $persona = $this->servidores->actualizar($persona, $peticion->validated());

        return ApiResponse::ok(new ServidorPanelResource($persona), 'Servidor público actualizado.');
    }

    public function destroy(RetirarCatalogoRequest $peticion, Persona $persona): JsonResponse
    {
        Gate::authorize('delete', $persona);
        $persona = $this->servidores->retirar($persona, $peticion->validated('motivo_retiro'));

        return ApiResponse::ok(new ServidorPanelResource($persona), 'Servidor público retirado.');
    }
}
