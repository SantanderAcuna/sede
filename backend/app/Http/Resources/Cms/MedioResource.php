<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\Medio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Medio */
final class MedioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'medio',
            'nombre' => $this->nombre,
            'tipo' => ['codigo' => $this->tipo->codigo, 'nombre' => $this->tipo->nombre],
            'alt_defecto' => $this->alt_defecto,
            'es_decorativo' => $this->es_decorativo,
            'credito' => $this->credito,
            'licencia' => $this->licencia,
            'ancho_px' => $this->ancho_px,
            'alto_px' => $this->alto_px,
            'idioma' => $this->idioma?->codigo,
            'es_publico' => $this->es_publico,
            'retirado_en' => $this->retirado_en?->toIso8601String(),
            'motivo_retiro' => $this->motivo_retiro,
            'variantes' => $this->variantes->map(static fn ($variante): array => [
                'sufijo' => $variante->sufijo,
                'formato' => $variante->formato,
                'ancho_px' => $variante->ancho_px,
                'alto_px' => $variante->alto_px,
                'bytes' => $variante->bytes,
            ])->all(),
            'archivo' => [
                'uuid' => $this->archivo->uuid,
                'nombre_original' => $this->archivo->original_filename,
                'mime' => $this->archivo->mime_type,
                'bytes' => $this->archivo->size,
                'hash_sha256' => $this->archivo->hash_sha256,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
