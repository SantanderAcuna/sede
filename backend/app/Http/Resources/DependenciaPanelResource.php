<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Dependencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una dependencia tal como la edita el panel: la forma liviana más los campos de contenido.
 *
 * El formulario necesita la misión, la visión, la fuente, las secciones y el perfil para
 * precargarlos; el listado público no, y por eso viven aparte (ver `DependenciaResource`).
 *
 * @mixin Dependencia
 */
final class DependenciaPanelResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...(new DependenciaResource($this->resource))->toArray($request),
            'mision' => $this->mision,
            'vision' => $this->vision,
            'organigrama_descripcion' => $this->organigrama_descripcion,
            'fuente_url' => $this->fuente_url,
            'secciones' => $this->secciones ?? [],
            'responsable_perfil' => (object) ($this->responsable_perfil ?? []),
            'organigrama_url' => $this->organigrama_uuid === null ? null : '/api/v1/dependencias/'.$this->uuid.'/organigrama',
        ];
    }
}
