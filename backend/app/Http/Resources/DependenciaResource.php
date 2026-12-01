<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Dependencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una dependencia pública de la entidad.
 *
 * @mixin Dependencia
 */
final class DependenciaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'nivel_jerarquia' => (int) $this->nivel_jerarquia,
            'padre_id' => $this->dependencia_padre_id,
            'correo' => $this->correo,
            'extension' => $this->extension,
            'entidad_id' => $this->entidad_id,
            'funciones' => $this->funciones,
            'responsable_nombre' => $this->responsable_nombre,
            'responsable_cargo' => $this->responsable_cargo,
            'orden' => (int) $this->orden,
        ];
    }
}
