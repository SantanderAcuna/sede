<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Dependencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una dependencia vista desde otra: lo justo para nombrarla y enlazarla.
 *
 * Es el elemento de la «ruta» (los ancestros de una dependencia) y de sus dependencias hijas en la ficha
 * pública. Lleva el responsable porque la tarjeta de una adscrita lo muestra; no lleva nada más
 * para que abrir una dependencia no arrastre el árbol completo.
 *
 * @mixin Dependencia
 */
final class DependenciaEnlaceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'tipo' => $this->tipo?->value,
            'tipo_etiqueta' => $this->tipo?->etiqueta(),
            'responsable_nombre' => $this->responsable_nombre,
            'responsable_cargo' => $this->responsable_cargo,
        ];
    }
}
