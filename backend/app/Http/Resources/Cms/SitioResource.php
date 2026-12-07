<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\Sitio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Sitio */
final class SitioResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'sitio',
            'nombre' => $this->nombre,
            'slug' => $this->slug,
            'es_micrositio' => $this->dependencia_id !== null,
            'dominio_principal' => $this->dominio_principal,
            'url_base' => $this->url_base,
            'activo' => $this->activo,
        ];
    }
}
