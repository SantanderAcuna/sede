<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Fila de `per.v_hoja_vida_publica` (1.14). */
/**
 * @property string $uuid
 * @property string $nombres_apellidos
 * @property string $cargo_aspirado
 * @property string|null $proceso
 * @property string|null $fecha_publicacion
 * @property string|null $documento_url
 * @property string $correo_comentarios
 */
final class HojaVidaPublicaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'aspirante' => $this->nombres_apellidos,
            'cargo_aspirado' => $this->cargo_aspirado,
            'proceso' => $this->proceso,
            'publicada_en' => $this->fecha_publicacion,
            'documento_url' => $this->documento_url,
            'correo_comentarios' => $this->correo_comentarios,
        ];
    }
}
