<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Contacto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un canal de contacto con su tipo del catálogo.
 *
 * @mixin Contacto
 */
final class ContactoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'tipo' => [
                'id' => $this->tipo?->id,
                'codigo' => $this->tipo?->codigo,
                'nombre' => $this->tipo?->nombre,
            ],
            'valor' => $this->valor,
            'prefijo_pais' => $this->prefijo_pais,
            'canal' => $this->canal,
            'sede_id' => $this->sede_id,
            'dependencia_id' => $this->dependencia_id,
        ];
    }
}
