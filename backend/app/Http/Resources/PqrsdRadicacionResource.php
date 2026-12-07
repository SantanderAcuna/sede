<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\PqrsdSolicitud;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * El acuse de recibo en pantalla: lo que la persona recibe al radicar. Devuelve el radicado y el
 * código de seguimiento —que sólo se muestra aquí— y nada de lo que escribió.
 *
 * @mixin PqrsdSolicitud
 */
final class PqrsdRadicacionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'type' => 'pqrsd',
            'radicado' => $this->radicado,
            'codigo_seguimiento' => $this->codigo_seguimiento,
            'tipo' => $this->tipo->value,
            'estado' => $this->estado->value,
            'fecha_radicacion' => $this->created_at->toIso8601String(),
            'acuse' => [
                // El contrato la declara obligatoria: el acuse se emite al radicar, así que sin la
                // relación cargada su fecha es la de la radicación.
                'emitido_en' => ($this->acuse->emitido_en ?? $this->created_at)->toIso8601String(),
                'enviado_por_correo' => $this->acuse->enviado_por_correo ?? false,
            ],
        ];
    }
}
