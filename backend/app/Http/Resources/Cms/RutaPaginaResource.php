<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\PaginaRuta;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PaginaRuta */
final class RutaPaginaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'ruta',
            'idioma' => $this->idioma->codigo,
            'slug' => $this->slug,
            'es_canonica' => $this->es_canonica,
            'es_actual' => $this->es_actual,
        ];
    }
}
