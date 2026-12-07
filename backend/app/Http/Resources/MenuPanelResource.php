<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un ítem de menú en el panel, con sus roles de acceso y su ubicación.
 *
 * @mixin Menu
 */
final class MenuPanelResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'slug' => $this->slug,
            'etiqueta' => $this->etiqueta,
            'ruta' => $this->ruta,
            'descripcion' => $this->descripcion,
            'ambito' => $this->ambito,
            'ubicacion' => $this->ubicacion === null ? null : [
                'id' => $this->ubicacion->id,
                'codigo' => $this->ubicacion->codigo,
            ],
            'menu_id' => $this->menu_id,
            'orden' => (int) $this->orden,
            'tipo' => $this->tipo,
            'activo' => (bool) $this->activo,
            'en_sitemap' => (bool) $this->en_sitemap,
            'en_mapa_sitio' => (bool) $this->en_mapa_sitio,
            'icono' => $this->icono,
            'permiso' => $this->permiso,
            'roles' => $this->whenLoaded('rolesAsignados', fn () => $this->rolesAsignados->map(static fn ($rol): array => [
                'id' => $rol->id,
                'name' => $rol->name,
            ])->values()->all()),
            'retirado_en' => $this->retirado_en?->toIso8601String(),
        ];
    }
}
