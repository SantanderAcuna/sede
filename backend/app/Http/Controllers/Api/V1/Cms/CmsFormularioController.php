<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\FormularioServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\GuardarCampoRequest;
use App\Http\Requests\Cms\GuardarFormularioRequest;
use App\Http\Requests\Cms\OrdenarCamposRequest;
use App\Http\Resources\Cms\CampoFormularioResource;
use App\Http\Resources\Cms\FormularioResource;
use App\Models\Cms\Formulario;
use App\Models\Cms\FormularioCampo;
use App\Models\Cms\Sitio;
use App\Models\User;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Formularios de un sitio y sus campos: lo que una página puede mostrar para que la ciudadanía envíe información.
 *
 * Permisos del módulo `formularios`: `ver`, `crear` y `editar` (que cubre sus campos). Un formulario no se borra: se
 * desactiva, porque alguna página puede estar usándolo.
 *
 * @tags Panel · CMS
 */
final class CmsFormularioController extends Controller
{
    private const POR_PAGINA = 20;

    public function __construct(private readonly FormularioServiceInterface $formularios) {}

    public function index(Request $peticion, Sitio $sitio): JsonResponse
    {
        $porPagina = max(1, min(100, (int) $peticion->query('por_pagina', self::POR_PAGINA)));
        $texto = $peticion->query('q');
        $activo = match ($peticion->query('activo')) {
            '1', 'true' => true,
            '0', 'false' => false,
            default => null,
        };
        $pagina = $this->formularios->listar($sitio, is_string($texto) && $texto !== '' ? $texto : null, $activo, $porPagina);

        return ApiResponse::coleccion(FormularioResource::collection($pagina), $pagina);
    }

    public function show(Formulario $formulario): JsonResponse
    {
        return ApiResponse::ok(new FormularioResource($this->formularios->detalle($formulario)));
    }

    public function store(GuardarFormularioRequest $peticion, Sitio $sitio): JsonResponse
    {
        $creado = $this->formularios->crear($sitio, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('formulario_creado', 'formularios', $creado->id, ['clave' => $creado->clave]);

        return ApiResponse::created(new FormularioResource($creado), 'Formulario creado.');
    }

    public function update(GuardarFormularioRequest $peticion, Formulario $formulario): JsonResponse
    {
        $actualizado = $this->formularios->actualizar($formulario, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('formulario_actualizado', 'formularios', $actualizado->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok(new FormularioResource($actualizado), 'Formulario actualizado.');
    }

    public function storeCampo(GuardarCampoRequest $peticion, Formulario $formulario): JsonResponse
    {
        $campo = $this->formularios->agregarCampo($formulario, $peticion->validated());
        Huella::deSesion('formulario_campo_creado', 'formularios', $formulario->id, ['campo' => $campo->nombre, 'tipo' => $campo->tipo->codigo]);

        return ApiResponse::created(new CampoFormularioResource($campo), 'Campo agregado.');
    }

    public function updateCampo(GuardarCampoRequest $peticion, Formulario $formulario, FormularioCampo $campo): JsonResponse
    {
        $actualizado = $this->formularios->actualizarCampo($formulario, $campo->load(['tipo', 'opciones']), $peticion->validated());
        Huella::deSesion('formulario_campo_actualizado', 'formularios', $formulario->id, ['campo' => $actualizado->nombre]);

        return ApiResponse::ok(new CampoFormularioResource($actualizado), 'Campo actualizado.');
    }

    public function destroyCampo(Formulario $formulario, FormularioCampo $campo): JsonResponse
    {
        $this->formularios->eliminarCampo($campo);
        Huella::deSesion('formulario_campo_eliminado', 'formularios', $formulario->id, ['campo' => $campo->nombre]);

        return ApiResponse::ok(null, 'Campo eliminado.');
    }

    public function ordenarCampos(OrdenarCamposRequest $peticion, Formulario $formulario): JsonResponse
    {
        $this->formularios->ordenarCampos($formulario, array_values($peticion->validated('campos')));
        Huella::deSesion('formulario_campos_ordenados', 'formularios', $formulario->id, []);

        return ApiResponse::ok(null, 'Orden guardado.');
    }

    private function usuario(Request $peticion): User
    {
        /** @var User $usuario Las rutas exigen sesión. */
        $usuario = $peticion->user();

        return $usuario;
    }
}
