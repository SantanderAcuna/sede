<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\Formulario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un formulario del sitio. En la lista trae la cantidad de campos; en el detalle, los campos completos.
 *
 * @mixin Formulario
 */
final class FormularioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'formulario',
            'clave' => $this->clave,
            'nombre' => $this->nombre,
            'accion' => $this->accion,
            'metodo' => $this->metodo,
            'mensaje_exito' => $this->mensaje_exito,
            'mensaje_error' => $this->mensaje_error,
            'activo' => $this->activo,
            'total_campos' => $this->campos_count ?? $this->campos->count(),
            'campos' => $this->when($this->relationLoaded('campos'), fn () => CampoFormularioResource::collection($this->campos)->resolve()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
