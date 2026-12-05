<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\PermisoSeccion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PermisoSeccion */
final class PermisoSeccionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => 'seccion_editorial',
            'pagina' => ['uuid' => $this->pagina->uuid, 'clave' => $this->pagina->clave],
            'rol' => ['codigo' => $this->rol->codigo, 'nombre' => $this->rol->nombre],
            'otorgado_en' => $this->otorgado_en?->toIso8601String(),
            'otorgado_por' => $this->otorgante?->name,
        ];
    }
}
