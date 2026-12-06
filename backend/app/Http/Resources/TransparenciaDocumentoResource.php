<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\DTOs\Busqueda\ResultadoBusqueda;
use App\Support\Transparencia\Subsecciones;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * Un resultado de `GET /api/v1/transparencia/buscar` con la forma de `DocumentoItem`.
 *
 * La búsqueda reutiliza el índice de trámites y políticas que ya existe; no hay una tabla de
 * documentos de transparencia todavía. Los campos que ese modelo exigirá —archivo, hash, tamaño,
 * periodicidad— viajan nulos o vacíos, no inventados.
 *
 * @mixin ResultadoBusqueda
 */
final class TransparenciaDocumentoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var ResultadoBusqueda $resultado */
        $resultado = $this->resource;

        $slug = Str::slug($resultado->titulo);
        if ($slug === '') {
            $slug = 'documento';
        }

        return [
            'id' => $resultado->id,
            'type' => 'documento',
            'slug' => $slug.'-'.$resultado->id,
            'titulo' => $resultado->titulo,
            'descripcion' => $resultado->extracto,
            'fecha_publicacion' => $resultado->fecha,
            'fecha_documento' => null,
            'periodicidad' => null,
            'estado' => 'publicado',
            'destacado' => false,
            'indice_lecturabilidad' => null,
            'hash_sha256' => null,
            'tamano_bytes' => null,
            'formato_abierto' => true,
            'subseccion' => Subsecciones::porTipo($resultado->tipoRecurso),
            'categoria' => ['nombre' => $resultado->categoria],
            'tipo_documento' => [
                'codigo' => $resultado->tipoRecurso,
                'nombre' => $resultado->categoria,
            ],
            'archivo_url' => null,
            'metadatos' => [],
        ];
    }
}
