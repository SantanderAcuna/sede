<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Entidad;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una entidad del panel: raíz o ente adscrito, con su jerarquía.
 *
 * @mixin Entidad
 */
final class EntidadPanelResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'sigla' => $this->sigla,
            'nit' => $this->nit,
            'entidad_padre_id' => $this->entidad_padre_id,
            'mision' => $this->mision,
            'vision' => $this->vision,
            'retirado_en' => $this->retirado_en?->toIso8601String(),
        ];
    }
}
