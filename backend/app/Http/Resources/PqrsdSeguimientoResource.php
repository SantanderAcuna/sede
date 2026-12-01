<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\PqrsdEvento;
use App\Models\PqrsdSolicitud;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * La lectura pública del seguimiento: radicado, tipo, estado, fecha de radicación y la línea de
 * eventos (estado y fecha). Es una lista cerrada a propósito: ningún dato personal ni el texto
 * de la solicitud se añade aquí, y la prueba del endpoint falla si alguno aparece.
 *
 * @mixin PqrsdSolicitud
 */
final class PqrsdSeguimientoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'radicado' => $this->radicado,
            'tipo' => $this->tipo->value,
            'estado' => $this->estado->value,
            'fecha_radicacion' => $this->created_at->toIso8601String(),
            'eventos' => $this->eventos->map(static fn (PqrsdEvento $evento): array => [
                'estado' => $evento->estado->value,
                'fecha' => $evento->created_at->toIso8601String(),
            ])->all(),
        ];
    }
}
