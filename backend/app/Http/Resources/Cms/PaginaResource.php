<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\Pagina;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Pagina */
final class PaginaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'pagina',
            'clave' => $this->clave,
            'tipo' => ['codigo' => $this->tipo->codigo, 'nombre' => $this->tipo->nombre],
            'padre_uuid' => $this->padre?->uuid,
            'es_inicio' => $this->es_inicio,
            'orden' => $this->orden,
            'requiere_autenticacion' => $this->requiere_autenticacion,
            'visible_mapa_sitio' => $this->visible_mapa_sitio,
            'activa' => $this->activa,
            'rutas' => RutaPaginaResource::collection($this->rutas),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
