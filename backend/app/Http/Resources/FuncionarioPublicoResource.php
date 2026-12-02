<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Una fila del directorio público de funcionarios, con solo los campos que se publican.
 *
 * `foto_url` es una ruta pública estable del propio sitio, o null cuando no hay foto: entonces el
 * sitio muestra el icono de usuario. No lleva documento ni datos de contacto personales.
 *
 * @property array<string, mixed> $resource
 */
final class FuncionarioPublicoResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'origen' => $this->resource['origen'],
            'uuid' => $this->resource['uuid'],
            'nombre' => $this->resource['nombre'],
            'cargo' => $this->resource['cargo'],
            'perfil' => $this->resource['perfil'],
            'perfil_etiqueta' => $this->resource['perfil_etiqueta'],
            'dependencia' => $this->resource['dependencia'],
            'dependencia_uuid' => $this->resource['dependencia_uuid'],
            'es_responsable' => $this->resource['es_responsable'],
            'foto_url' => $this->resource['foto_url'],
        ];
    }
}
