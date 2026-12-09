<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\Acc\AccesibilidadServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Acc\GuardarCertificadoRequest;
use App\Http\Requests\Acc\GuardarEvaluacionRequest;
use App\Http\Requests\Acc\RetirarRegistroRequest;
use App\Http\Resources\Acc\CertificadoResource;
use App\Http\Resources\Acc\EvaluacionResource;
use App\Models\Acc\Certificado;
use App\Models\Acc\Evaluacion;
use App\Models\User;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Evaluación de accesibilidad y certificado, desde el panel.
 *
 * Permisos del módulo `accesibilidad`: `ver`, `crear`, `editar` y `publicar` (publicar o retirar el certificado y retirar una
 * evaluación).
 *
 * @tags Panel · Accesibilidad
 */
final class PanelAccesibilidadController extends Controller
{
    private const POR_PAGINA = 20;

    private const ESTADOS = ['vigente', 'retirada'];

    public function __construct(private readonly AccesibilidadServiceInterface $accesibilidad) {}

    public function evaluaciones(Request $peticion): JsonResponse
    {
        $porPagina = max(1, min(100, (int) $peticion->query('por_pagina', self::POR_PAGINA)));
        $codigo = $peticion->query('criterio');
        $estado = $peticion->query('estado');
        $pagina = $this->accesibilidad->evaluaciones(
            is_string($codigo) && preg_match('/^CC\d{1,2}$/', $codigo) === 1 ? $codigo : null,
            is_string($estado) && in_array($estado, self::ESTADOS, true) ? $estado : null,
            $porPagina,
        );

        return ApiResponse::coleccion(EvaluacionResource::collection($pagina), $pagina);
    }

    public function evaluar(GuardarEvaluacionRequest $peticion): JsonResponse
    {
        $evaluacion = $this->accesibilidad->evaluar($peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('evaluacion_accesibilidad_creada', 'accesibilidad', $evaluacion->id, ['criterio' => $evaluacion->criterio->codigo, 'cumple' => $evaluacion->cumple]);

        return ApiResponse::created(new EvaluacionResource($evaluacion), 'Evaluación registrada.');
    }

    public function retirarEvaluacion(RetirarRegistroRequest $peticion, Evaluacion $evaluacion): JsonResponse
    {
        $retirada = $this->accesibilidad->retirarEvaluacion($evaluacion, (string) $peticion->validated('motivo'), $this->usuario($peticion));
        Huella::deSesion('evaluacion_accesibilidad_retirada', 'accesibilidad', $retirada->id, ['motivo' => $retirada->motivo_retiro]);

        return ApiResponse::ok(new EvaluacionResource($retirada), 'Evaluación retirada.');
    }

    public function certificados(): JsonResponse
    {
        return ApiResponse::ok(CertificadoResource::collection($this->accesibilidad->certificados()));
    }

    public function crearCertificado(GuardarCertificadoRequest $peticion): JsonResponse
    {
        $certificado = $this->accesibilidad->crearCertificado($peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('certificado_accesibilidad_creado', 'accesibilidad', $certificado->id, ['version' => $certificado->version]);

        return ApiResponse::created(new CertificadoResource($certificado), 'Certificado creado como borrador.');
    }

    public function actualizarCertificado(GuardarCertificadoRequest $peticion, Certificado $certificado): JsonResponse
    {
        $actualizado = $this->accesibilidad->actualizarCertificado($certificado, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('certificado_accesibilidad_actualizado', 'accesibilidad', $actualizado->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok(new CertificadoResource($actualizado), 'Certificado actualizado.');
    }

    public function publicarCertificado(Request $peticion, Certificado $certificado): JsonResponse
    {
        $publicado = $this->accesibilidad->publicarCertificado($certificado, $this->usuario($peticion));
        Huella::deSesion('certificado_accesibilidad_publicado', 'accesibilidad', $publicado->id, ['version' => $publicado->version]);

        return ApiResponse::ok(new CertificadoResource($publicado), 'Certificado publicado.');
    }

    public function retirarCertificado(RetirarRegistroRequest $peticion, Certificado $certificado): JsonResponse
    {
        $retirado = $this->accesibilidad->retirarCertificado($certificado, (string) $peticion->validated('motivo'), $this->usuario($peticion));
        Huella::deSesion('certificado_accesibilidad_retirado', 'accesibilidad', $retirado->id, ['motivo' => $retirado->motivo_retiro]);

        return ApiResponse::ok(new CertificadoResource($retirado), 'Certificado retirado.');
    }

    private function usuario(Request $peticion): User
    {
        /** @var User $usuario Las rutas exigen sesión. */
        $usuario = $peticion->user();

        return $usuario;
    }
}
