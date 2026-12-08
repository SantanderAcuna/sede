<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un ítem del menú, plano: el árbol se arma en el cliente con `padre_uuid`.
 *
 * @mixin MenuItem
 *
 * @property MenuItem $resource
 */
final class ItemMenuResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'menu-item',
            'padre_uuid' => $this->padre?->uuid,
            'etiqueta' => $this->etiqueta,
            'pagina' => $this->pagina === null ? null : ['uuid' => $this->pagina->uuid, 'clave' => $this->pagina->clave],
            'url_externa' => $this->url_externa,
            'orden' => $this->orden,
            'icono' => $this->icono,
            'target' => $this->target,
            'rel' => $this->rel,
            'es_visible' => $this->es_visible,
            'vigente_desde' => $this->vigente_desde?->toDateString(),
            'vigente_hasta' => $this->vigente_hasta?->toDateString(),
        ];
    }
}
