<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\PaginaVersion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PaginaVersion */
final class VersionPaginaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'version_pagina',
            'pagina_uuid' => $this->pagina->uuid,
            'idioma' => $this->idioma->codigo,
            'estado' => ['codigo' => $this->estado->codigo, 'nombre' => $this->estado->nombre],
            'numero_version' => $this->numero_version,
            'titulo' => $this->titulo,
            'resumen' => $this->resumen,
            'seo_titulo' => $this->seo_titulo,
            'seo_descripcion' => $this->seo_descripcion,
            'seo_canonical' => $this->seo_canonical,
            'seo_robots' => $this->seo_robots,
            'motivo_cambio' => $this->motivo_cambio,
            'programada_para' => $this->programada_para?->toIso8601String(),
            'publicada_en' => $this->publicada_en?->toIso8601String(),
            'es_publicada' => $this->es_publicada,
            'retirado_en' => $this->retirado_en?->toIso8601String(),
            'motivo_retiro' => $this->motivo_retiro,
            'transiciones_disponibles' => $this->when($this->transiciones_disponibles !== null, $this->transiciones_disponibles),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
