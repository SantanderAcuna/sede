<?php

declare(strict_types=1);

namespace App\Http\Resources\Acc;

use App\Models\Acc\Evaluacion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una evaluación tal como la ve el panel, con el hallazgo y la persona que la registró (datos internos).
 *
 * @mixin Evaluacion
 */
final class EvaluacionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'evaluacion_accesibilidad',
            'criterio' => ['codigo' => $this->criterio->codigo, 'nombre' => $this->criterio->nombre],
            'url_evaluada' => $this->url_evaluada,
            'cumple' => $this->cumple,
            'nivel_conformidad' => $this->nivel_conformidad,
            'herramienta' => $this->herramienta,
            'hallazgo' => $this->hallazgo,
            'evidencia' => $this->evidencia === null ? null : ['uuid' => $this->evidencia->uuid, 'titulo' => $this->evidencia->titulo],
            'evaluado_en' => $this->evaluado_en->toDateString(),
            'evaluador' => $this->evaluador?->name,
            'estado' => $this->retirado_en === null ? 'vigente' : 'retirada',
            'retirado_en' => $this->retirado_en?->toIso8601String(),
            'motivo_retiro' => $this->motivo_retiro,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
