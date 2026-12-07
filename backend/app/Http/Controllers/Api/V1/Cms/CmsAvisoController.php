<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\AvisoServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\GuardarAvisoRequest;
use App\Http\Requests\Cms\RetirarAvisoRequest;
use App\Http\Resources\Cms\AvisoResource;
use App\Models\Cms\Aviso;
use App\Models\Cms\Sitio;
use App\Models\User;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Avisos de un sitio: los mensajes cortos que el sitio muestra en la cabecera, en el pie o como ventana.
 *
 * Permisos del módulo `avisos`: `ver`, `crear`, `editar` y `publicar` (retirar un aviso del sitio o volver a ponerlo).
 *
 * @tags Panel · CMS
 */
final class CmsAvisoController extends Controller
{
    private const POR_PAGINA = 20;

    private const ESTADOS = ['vigente', 'programado', 'vencido', 'oculto', 'retirado'];

    public function __construct(private readonly AvisoServiceInterface $avisos) {}

    public function index(Request $peticion, Sitio $sitio): JsonResponse
    {
        $porPagina = max(1, min(100, (int) $peticion->query('por_pagina', self::POR_PAGINA)));
        $estado = $peticion->query('estado');
        $pagina = $this->avisos->listar($sitio, is_string($estado) && in_array($estado, self::ESTADOS, true) ? $estado : null, $porPagina);

        return ApiResponse::coleccion(AvisoResource::collection($pagina), $pagina);
    }

    public function show(Aviso $aviso): JsonResponse
    {
        return ApiResponse::ok(new AvisoResource($this->avisos->detalle($aviso)));
    }

    public function store(GuardarAvisoRequest $peticion, Sitio $sitio): JsonResponse
    {
        $aviso = $this->avisos->crear($sitio, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('aviso_creado', 'avisos', $aviso->id, ['tipo' => $aviso->tipo->codigo, 'ubicacion' => $aviso->ubicacion]);

        return ApiResponse::created(new AvisoResource($aviso), 'Aviso creado.');
    }

    public function update(GuardarAvisoRequest $peticion, Aviso $aviso): JsonResponse
    {
        $actualizado = $this->avisos->actualizar($aviso, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('aviso_actualizado', 'avisos', $actualizado->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok(new AvisoResource($actualizado), 'Aviso actualizado.');
    }

    public function retirar(RetirarAvisoRequest $peticion, Aviso $aviso): JsonResponse
    {
        $retirado = $this->avisos->retirar($aviso, (string) $peticion->validated('motivo'), $this->usuario($peticion));
        Huella::deSesion('aviso_retirado', 'avisos', $retirado->id, ['motivo' => $retirado->motivo_retiro]);

        return ApiResponse::ok(new AvisoResource($retirado), 'Aviso retirado.');
    }

    public function reactivar(Request $peticion, Aviso $aviso): JsonResponse
    {
        $reactivado = $this->avisos->reactivar($aviso, $this->usuario($peticion));
        Huella::deSesion('aviso_reactivado', 'avisos', $reactivado->id, []);

        return ApiResponse::ok(new AvisoResource($reactivado), 'Aviso reactivado.');
    }

    private function usuario(Request $peticion): User
    {
        /** @var User $usuario Las rutas exigen sesión. */
        $usuario = $peticion->user();

        return $usuario;
    }
}
