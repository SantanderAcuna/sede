<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\Menu;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Menu
 *
 * @property Menu $resource
 */
final class MenuCmsResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'menu',
            'clave' => $this->clave,
            'nombre' => $this->nombre,
            'descripcion' => $this->descripcion,
            'ubicacion' => ['codigo' => $this->ubicacion->codigo, 'nombre' => $this->ubicacion->nombre],
            'maxima_profundidad' => $this->maxima_profundidad,
            'es_visible' => $this->es_visible,
            'orden' => $this->orden,
            'items_count' => $this->items_count,
            'items' => ItemMenuResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
