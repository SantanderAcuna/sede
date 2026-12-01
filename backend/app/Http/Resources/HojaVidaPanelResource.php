<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\HojaVidaPublicada;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin HojaVidaPublicada */
final class HojaVidaPanelResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'persona' => $this->whenLoaded('persona', fn () => $this->persona === null ? null : ['id' => $this->persona->id, 'uuid' => $this->persona->uuid, 'nombres_apellidos' => $this->persona->nombres_apellidos]),
            'cargo_aspirado' => $this->cargo_aspirado,
            'proceso' => $this->proceso,
            'documento_url' => $this->documento_url,
            'correo_comentarios' => $this->correo_comentarios,
            'fecha_publicacion' => $this->fecha_publicacion,
            'fecha_retiro' => $this->fecha_retiro,
        ];
    }
}
