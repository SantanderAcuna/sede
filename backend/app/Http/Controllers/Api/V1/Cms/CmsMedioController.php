<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\MedioServiceInterface;
use App\Enums\OrdenDeMedios;
use App\Exceptions\Cms\EstadoDeMedioInvalido;
use App\Exceptions\Cms\MedioEnUso;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\GuardarMedioRequest;
use App\Http\Requests\Cms\RetirarMedioRequest;
use App\Http\Resources\Cms\MedioResource;
use App\Models\Cms\Medio;
use App\Models\Cms\Sitio;
use App\Models\User;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use App\Support\Cms\FiltrosDeMedios;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Mediateca de un sitio: archivos con su ficha editorial.
 *
 * Los permisos son los de archivos (`archivos.ver`, `archivos.crear`, `archivos.editar` y `archivos.eliminar`): la mediateca es parte de la
 * gestión de archivos del sistema, no un módulo aparte.
 *
 * @tags Panel · CMS
 */
final class CmsMedioController extends Controller
{
    private const POR_PAGINA = 24;

    /**
     * Lo que acepta el filtro `retirados` de la lista. La regla `boolean` de Laravel no admite `true`/`false` como texto, y es así como el
     * panel (axios) envía un booleano en la consulta; sin estas dos, el filtro «Retirados» respondía 422.
     */
    private const VALORES_DE_RETIRADOS = ['true', 'false', '1', '0'];

    public function __construct(private readonly MedioServiceInterface $medios) {}

    public function index(Request $peticion, Sitio $sitio): JsonResponse
    {
        $peticion->validate(['orden' => ['nullable', 'string', Rule::enum(OrdenDeMedios::class)], 'retirados' => ['nullable', Rule::in(self::VALORES_DE_RETIRADOS)]]);
        $porPagina = max(1, min(100, (int) $peticion->query('por_pagina', self::POR_PAGINA)));
        $filtros = new FiltrosDeMedios($this->texto($peticion, 'q'), $this->texto($peticion, 'tipo'), OrdenDeMedios::tryFrom((string) $peticion->query('orden')) ?? OrdenDeMedios::porDefecto(), $peticion->boolean('retirados'));
        $pagina = $this->medios->listar($sitio, $filtros, $porPagina);

        return ApiResponse::coleccion(MedioResource::collection($pagina), $pagina);
    }

    public function show(Medio $medio): JsonResponse
    {
        $detalle = $this->medios->detalle($medio);

        return ApiResponse::ok((new MedioResource($detalle))->resolve() + ['usos' => $this->medios->usos($detalle)]);
    }

    public function store(GuardarMedioRequest $peticion, Sitio $sitio): JsonResponse
    {
        $medio = $this->medios->crear($sitio, $peticion->file('archivo') ?? abort(422), $peticion->safe()->except('archivo'), $this->usuario($peticion));
        Huella::deSesion('medio_creado', 'medios', $medio->id, ['nombre' => $medio->nombre, 'tipo' => $medio->tipo->codigo]);

        return ApiResponse::created(new MedioResource($medio), 'Medio agregado a la mediateca.');
    }

    public function update(GuardarMedioRequest $peticion, Medio $medio): JsonResponse
    {
        $actualizado = $this->medios->actualizar($medio, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('medio_actualizado', 'medios', $medio->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok(new MedioResource($actualizado), 'Medio actualizado.');
    }

    public function retirar(RetirarMedioRequest $peticion, Medio $medio): JsonResponse
    {
        try {
            $retirado = $this->medios->retirar($medio, (string) $peticion->validated('motivo_retiro'), $this->usuario($peticion));
        } catch (MedioEnUso|EstadoDeMedioInvalido $error) {
            return ApiResponse::conflict($error->getMessage());
        }
        Huella::deSesion('medio_retirado', 'medios', $medio->id, ['campos' => ['retirado_en', 'motivo_retiro'], 'nombre' => $medio->nombre]);

        return ApiResponse::ok(new MedioResource($retirado), 'Medio retirado.');
    }

    public function reactivar(Request $peticion, Medio $medio): JsonResponse
    {
        try {
            $activo = $this->medios->reactivar($medio, $this->usuario($peticion));
        } catch (EstadoDeMedioInvalido $error) {
            return ApiResponse::conflict($error->getMessage());
        }
        Huella::deSesion('medio_reactivado', 'medios', $medio->id, ['campos' => ['retirado_en', 'motivo_retiro'], 'nombre' => $medio->nombre]);

        return ApiResponse::ok(new MedioResource($activo), 'Medio reactivado.');
    }

    private function texto(Request $peticion, string $clave): ?string
    {
        $valor = $peticion->query($clave);

        return is_string($valor) && $valor !== '' ? $valor : null;
    }

    private function usuario(Request $peticion): User
    {
        /** @var User $usuario Las rutas exigen sesión. */
        $usuario = $peticion->user();

        return $usuario;
    }
}
