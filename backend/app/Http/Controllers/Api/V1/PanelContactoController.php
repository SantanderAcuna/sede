<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\CatalogoAdminServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarContactoRequest;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Requests\RetirarCatalogoRequest;
use App\Http\Resources\ContactoResource;
use App\Models\Contacto;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Gestión de contactos desde el panel. Cada acción exige su permiso (ver Policies).
 *
 * @tags Panel · Catálogos
 */
final class PanelContactoController extends Controller
{
    public function __construct(
        private readonly CatalogoAdminServiceInterface $catalogo,
    ) {}

    /**
     * @operationId panelListarContactos
     */
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        $pagina = $this->catalogo->contactos((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(ContactoResource::collection($pagina), $pagina);
    }

    /**
     * @operationId panelCrearContacto
     */
    public function store(GuardarContactoRequest $peticion): JsonResponse
    {
        $registro = $this->catalogo->crearContacto($peticion->validated());

        return ApiResponse::created(new ContactoResource($registro), 'Contacto creado.');
    }

    /**
     * @operationId panelRetirarContacto
     */
    public function destroy(RetirarCatalogoRequest $peticion, Contacto $contacto): JsonResponse
    {
        $registro = $this->catalogo->retirarContacto($contacto, $peticion->validated('motivo_retiro'));

        return ApiResponse::ok(new ContactoResource($registro), 'Contacto retirado.');
    }

    /**
     * @operationId panelActualizarContacto
     */
    public function update(GuardarContactoRequest $peticion, Contacto $contacto): JsonResponse
    {
        $registro = $this->catalogo->actualizarContacto($contacto, $peticion->validated());

        return ApiResponse::ok(new ContactoResource($registro), 'Contacto actualizado.');
    }
}
