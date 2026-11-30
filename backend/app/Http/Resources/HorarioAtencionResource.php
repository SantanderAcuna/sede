<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\HorarioAtencion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una franja horaria de una sede.
 *
 * @mixin HorarioAtencion
 */
final class HorarioAtencionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'dia_semana' => (int) $this->dia_semana,
            'hora_inicio' => substr((string) $this->hora_inicio, 0, 5),
            'hora_fin' => substr((string) $this->hora_fin, 0, 5),
        ];
    }
}
