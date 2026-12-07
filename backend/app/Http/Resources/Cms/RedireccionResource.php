<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\Redireccion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una redirección del sitio. En una 410 el destino va vacío.
 *
 * @mixin Redireccion
 */
final class RedireccionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'redireccion',
            'tipo' => ['codigo' => $this->tipo->codigo, 'nombre' => $this->tipo->nombre],
            'origen' => $this->origen,
            'destino' => $this->destino,
            'es_activa' => $this->es_activa,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
