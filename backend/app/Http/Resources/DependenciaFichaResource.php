<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Dependencia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * La ficha pública de una dependencia: todo lo que muestra su vista individual en el sitio.
 *
 * Compone la forma liviana (`DependenciaResource`) en lugar de heredarla, y le suma la misión, la
 * visión, las secciones que la Alcaldía publica de ella, el perfil de su responsable, su lugar en la
 * estructura (entidad, ruta de ancestros, dependencias hijas) y sus contactos vigentes.
 *
 * Espera la dependencia con `entidad`, `padre.padre.padre.padre`, `hijas` y `contactos.tipo` ya
 * cargados (ver `CatalogoPublicoRepository::buscarDependencia`): así armar la respuesta no consulta
 * la base.
 *
 * @mixin Dependencia
 */
final class DependenciaFichaResource extends JsonResource
{
    /**
     * @param  Dependencia  $dependencia  La dependencia con sus relaciones cargadas.
     * @param  string  $telefonoEntidad  Conmutador de la Alcaldía, o vacío si no le corresponde.
     */
    public function __construct(Dependencia $dependencia, private readonly string $telefonoEntidad = '')
    {
        parent::__construct($dependencia);
    }

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...(new DependenciaResource($this->resource))->toArray($request),
            'mision' => $this->mision,
            'vision' => $this->vision,
            'secciones' => $this->seccionesPublicadas(),
            'responsable_perfil' => $this->perfilDelResponsable(),
            'fuente_url' => $this->fuente_url,
            // Organigrama de procedimientos (imagen): el texto alternativo lo da el nombre de la dependencia.
            'organigrama' => $this->organigrama_uuid === null ? null : [
                'url' => '/api/v1/dependencias/'.$this->uuid.'/organigrama',
                'alt' => 'Organigrama de procedimientos de '.$this->nombre,
                'descripcion' => $this->organigrama_descripcion,
                // Formato y peso para el enlace de descarga (diseño 5.2 de 15_Diseno_Frontend).
                'formato' => strtoupper(pathinfo((string) $this->organigrama?->filename, PATHINFO_EXTENSION)),
                'bytes' => (int) $this->organigrama?->size,
            ],
            'entidad' => [
                'uuid' => $this->entidad?->uuid,
                'nombre' => $this->entidad?->nombre,
                'sigla' => $this->entidad?->sigla,
            ],
            'ruta' => DependenciaEnlaceResource::collection($this->ancestros())->resolve($request),
            'hijas' => DependenciaEnlaceResource::collection($this->hijas)->resolve($request),
            'telefono_entidad' => $this->telefonoEntidad,
            'contactos' => ContactoResource::collection($this->contactos)->resolve($request),
        ];
    }
}
