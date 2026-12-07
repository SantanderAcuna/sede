<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\Aviso;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un aviso del sitio con su estado ya calculado: retirado, oculto, programado, vencido o vigente.
 *
 * @mixin Aviso
 */
final class AvisoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'aviso',
            'tipo' => ['codigo' => $this->tipo->codigo, 'nombre' => $this->tipo->nombre],
            'mensaje' => $this->mensaje,
            'url_destino' => $this->url_destino,
            'ubicacion' => $this->ubicacion,
            'vigente_desde' => $this->vigente_desde?->toIso8601String(),
            'vigente_hasta' => $this->vigente_hasta?->toIso8601String(),
            'es_visible' => $this->es_visible,
            'estado' => $this->estado(),
            'fecha_publicacion' => $this->fecha_publicacion?->toIso8601String(),
            'retirado_en' => $this->retirado_en?->toIso8601String(),
            'motivo_retiro' => $this->motivo_retiro,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /** El retiro manda sobre lo demás; después, lo oculto; después, el momento respecto de la vigencia. */
    private function estado(): string
    {
        $ahora = now();
        if ($this->retirado_en !== null) {
            return 'retirado';
        }
        if (! $this->es_visible) {
            return 'oculto';
        }
        if ($this->vigente_desde !== null && $this->vigente_desde->greaterThan($ahora)) {
            return 'programado';
        }
        if ($this->vigente_hasta !== null && $this->vigente_hasta->lessThan($ahora)) {
            return 'vencido';
        }

        return 'vigente';
    }
}
