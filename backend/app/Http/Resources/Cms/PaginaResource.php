<?php

declare(strict_types=1);

namespace App\Http\Resources\Cms;

use App\Models\Cms\Pagina;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Pagina */
final class PaginaResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'type' => 'pagina',
            'clave' => $this->clave,
            'sitio_uuid' => $this->sitio->uuid,
            'tipo' => ['codigo' => $this->tipo->codigo, 'nombre' => $this->tipo->nombre],
            'padre_uuid' => $this->padre?->uuid,
            'es_inicio' => $this->es_inicio,
            'orden' => $this->orden,
            'requiere_autenticacion' => $this->requiere_autenticacion,
            'visible_mapa_sitio' => $this->visible_mapa_sitio,
            'activa' => $this->activa,
            'rutas' => RutaPaginaResource::collection($this->rutas),
            'version_actual' => $this->whenLoaded('versionActual', fn (): ?array => $this->resumenDeVersion()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Lo mínimo de la versión más reciente para la lista: se abre la página para ver el resto.
     *
     * @return array<string, mixed>|null Vacío cuando la página aún no tiene ninguna versión.
     */
    private function resumenDeVersion(): ?array
    {
        $version = $this->versionActual;
        if ($version === null) {
            return null;
        }

        return [
            'uuid' => $version->uuid,
            'numero_version' => $version->numero_version,
            'titulo' => $version->titulo,
            'estado' => ['codigo' => $version->estado->codigo, 'nombre' => $version->estado->nombre],
            'updated_at' => $version->updated_at?->toIso8601String(),
        ];
    }
}
