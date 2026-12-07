<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\DocumentoTransparencia;
use App\Support\Transparencia\Subsecciones;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DocumentoTransparencia */
final class DocumentoTransparenciaPanelResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'documento',
            'slug' => $this->slug,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'tipo_id' => $this->tipo_id,
            'tipo' => $this->tipo === null ? null : ['codigo' => $this->tipo->codigo, 'nombre' => $this->tipo->nombre],
            'subseccion' => $this->subseccion,
            'subseccion_nombre' => Subsecciones::NOMBRES[$this->subseccion],
            'fecha_documento' => $this->fecha_documento?->toDateString(),
            'formato_abierto' => $this->formato_abierto,
            'url_externa' => $this->url_externa,
            'archivo' => $this->archivo === null ? null : [
                'uuid' => $this->archivo->uuid,
                'nombre' => $this->archivo->original_filename,
                'mime_type' => $this->archivo->mime_type,
                'tamano_bytes' => (int) $this->archivo->size,
            ],
            'estado' => $this->estado(),
            'publicado_en' => $this->fecha_publicacion?->toIso8601String(),
            'retirado_en' => $this->retirado_en?->toIso8601String(),
            'motivo_retiro' => $this->motivo_retiro,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /** `borrador`, `publicado` o `retirado`: el estado que el panel muestra, derivado de las fechas. */
    private function estado(): string
    {
        if ($this->retirado_en !== null) {
            return 'retirado';
        }

        return $this->fecha_publicacion === null ? 'borrador' : 'publicado';
    }
}
