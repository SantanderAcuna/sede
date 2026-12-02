<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Dependencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una dependencia de la entidad en su forma liviana: la que viaja en los listados (formulario de
 * petición, índice del sitio, directorio de servidores, `/entidad`).
 *
 * La misión, la visión, las secciones y el perfil del responsable pesan y solo se piden al abrir una
 * dependencia: ver `DependenciaFichaResource` (sitio) y `DependenciaPanelResource` (panel).
 *
 * @mixin Dependencia
 */
final class DependenciaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'nombre' => $this->nombre,
            'codigo' => $this->codigo,
            'nivel_jerarquia' => (int) $this->nivel_jerarquia,
            'padre_id' => $this->dependencia_padre_id,
            'correo' => $this->correo,
            'extension' => $this->extension,
            'entidad_id' => $this->entidad_id,
            'funciones' => $this->funciones,
            'responsable_nombre' => $this->responsable_nombre,
            'responsable_cargo' => $this->responsable_cargo,
            'orden' => (int) $this->orden,
            'tipo' => $this->tipo?->value,
            'tipo_etiqueta' => $this->tipo?->etiqueta(),
        ];
    }
}
