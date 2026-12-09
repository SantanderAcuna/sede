<?php

declare(strict_types=1);

namespace App\Http\Resources\Acc;

use App\Models\Acc\Certificado;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un certificado de accesibilidad con su estado: borrador, publicado o retirado.
 *
 * @mixin Certificado
 */
final class CertificadoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'certificado_accesibilidad',
            'version' => $this->version,
            'emisor_nombre' => $this->emisor_nombre,
            'emisor_cargo' => $this->emisor_cargo,
            'fecha_emision' => $this->fecha_emision->toDateString(),
            'vigencia_hasta' => $this->vigencia_hasta?->toDateString(),
            'nivel_wcag' => $this->nivel_wcag,
            'url_certificado' => $this->url_certificado,
            'porcentaje_cumplimiento' => $this->porcentaje_cumplimiento === null ? null : (float) $this->porcentaje_cumplimiento,
            'estado' => $this->estado(),
            'fecha_publicacion' => $this->fecha_publicacion?->toIso8601String(),
            'retirado_en' => $this->retirado_en?->toIso8601String(),
            'motivo_retiro' => $this->motivo_retiro,
        ];
    }
}
