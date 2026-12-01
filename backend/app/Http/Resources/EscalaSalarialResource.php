<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\EscalaSalarial;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EscalaSalarial */
final class EscalaSalarialResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo' => $this->codigo,
            'grado' => $this->grado,
            'categoria' => $this->categoria,
            'valor' => $this->valor,
            'fecha_publicacion' => $this->fecha_publicacion,
            'retirado_en' => $this->retirado_en,
        ];
    }
}
