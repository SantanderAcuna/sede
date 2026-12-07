<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\VinculacionContrato;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Contrato en el panel. Solo los campos de RF-F3-06; nada de datos personales.
 *
 * @mixin VinculacionContrato
 */
final class ContratoPanelResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'objeto' => $this->objeto,
            'valor_total' => $this->valor_total,
            'fecha_inicio' => $this->fecha_inicio->toDateString(),
            'fecha_fin' => $this->fecha_fin?->toDateString(),
            'fecha_publicacion' => $this->fecha_publicacion,
            'retirado_en' => $this->retirado_en,
        ];
    }
}
