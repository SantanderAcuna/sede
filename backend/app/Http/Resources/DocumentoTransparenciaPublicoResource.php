<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\DocumentoPublico;
use App\Support\Transparencia\Subsecciones;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DocumentoPublico */
final class DocumentoTransparenciaPublicoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'documento',
            'slug' => $this->slug,
            'titulo' => $this->titulo,
            'descripcion' => $this->descripcion,
            'tipo' => ['codigo' => $this->tipo_codigo, 'nombre' => $this->tipo_nombre],
            'subseccion' => Subsecciones::porCodigo(Subsecciones::CODIGOS[$this->subseccion]),
            'fecha_documento' => $this->fecha_documento?->toDateString(),
            'vigencia' => $this->vigencia,
            'formato_abierto' => (bool) $this->formato_abierto,
            'publicado_en' => $this->fecha_publicacion->toIso8601String(),
            'archivo' => $this->archivo === null ? null : [
                'url' => '/api/v1/transparencia/documentos/'.$this->slug.'/archivo',
                'nombre' => $this->archivo->original_filename,
                'mime_type' => $this->archivo->mime_type,
                'tamano_bytes' => (int) $this->archivo->size,
                'hash_sha256' => $this->archivo->hash_sha256,
            ],
            'url_externa' => $this->url_externa,
        ];
    }
}
