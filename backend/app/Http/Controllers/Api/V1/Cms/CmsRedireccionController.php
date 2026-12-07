<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\RedireccionServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\GuardarRedireccionRequest;
use App\Http\Resources\Cms\RedireccionResource;
use App\Models\Cms\Redireccion;
use App\Models\Cms\Sitio;
use App\Models\User;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Redirecciones de un sitio: llevan una dirección anterior a la nueva para no romper enlaces, o marcan un contenido eliminado.
 *
 * Permisos del módulo `redirecciones`: `ver`, `crear`, `editar` y `eliminar`.
 *
 * @tags Panel · CMS
 */
final class CmsRedireccionController extends Controller
{
    private const POR_PAGINA = 20;

    public function __construct(private readonly RedireccionServiceInterface $redirecciones) {}

    public function index(Request $peticion, Sitio $sitio): JsonResponse
    {
        $porPagina = max(1, min(100, (int) $peticion->query('por_pagina', self::POR_PAGINA)));
        $pagina = $this->redirecciones->listar($sitio, $this->texto($peticion, 'q'), $this->texto($peticion, 'tipo'), $this->activa($peticion), $porPagina);

        return ApiResponse::coleccion(RedireccionResource::collection($pagina), $pagina);
    }

    public function show(Redireccion $redireccion): JsonResponse
    {
        return ApiResponse::ok(new RedireccionResource($this->redirecciones->detalle($redireccion)));
    }

    public function store(GuardarRedireccionRequest $peticion, Sitio $sitio): JsonResponse
    {
        $creada = $this->redirecciones->crear($sitio, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('redireccion_creada', 'redirecciones', $creada->id, ['tipo' => $creada->tipo->codigo, 'origen' => $creada->origen]);

        return ApiResponse::created(new RedireccionResource($creada), 'Redirección creada.');
    }

    public function update(GuardarRedireccionRequest $peticion, Redireccion $redireccion): JsonResponse
    {
        $actualizada = $this->redirecciones->actualizar($redireccion->load('tipo'), $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('redireccion_actualizada', 'redirecciones', $actualizada->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok(new RedireccionResource($actualizada), 'Redirección actualizada.');
    }

    public function destroy(Redireccion $redireccion): JsonResponse
    {
        $this->redirecciones->eliminar($redireccion);
        Huella::deSesion('redireccion_eliminada', 'redirecciones', $redireccion->id, ['origen' => $redireccion->origen]);

        return ApiResponse::ok(null, 'Redirección eliminada.');
    }

    private function texto(Request $peticion, string $clave): ?string
    {
        $valor = $peticion->query($clave);

        return is_string($valor) && $valor !== '' ? $valor : null;
    }

    /** `activa=1` solo activas, `activa=0` solo apagadas; cualquier otro valor trae todas. */
    private function activa(Request $peticion): ?bool
    {
        return match ($peticion->query('activa')) {
            '1', 'true' => true,
            '0', 'false' => false,
            default => null,
        };
    }

    private function usuario(Request $peticion): User
    {
        /** @var User $usuario Las rutas exigen sesión. */
        $usuario = $peticion->user();

        return $usuario;
    }
}
