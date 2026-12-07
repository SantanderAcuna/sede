<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Sede;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una sede física con su ubicación y horarios.
 *
 * @mixin Sede
 */
final class SedeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'direccion' => $this->direccion,
            'departamento' => $this->departamento?->nombre,
            'departamento_id' => $this->departamento_id,
            'municipio' => $this->municipio?->nombre,
            'municipio_id' => $this->municipio_id,
            'telefono' => $this->telefono,
            'correo' => $this->correo,
            'es_principal' => (bool) $this->es_principal,
            'horarios' => HorarioAtencionResource::collection($this->whenLoaded('horarios')),
        ];
    }
}
