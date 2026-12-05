<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListarDocumentosTransparenciaRequest;
use App\Http\Resources\DocumentoTransparenciaPublicoResource;
use App\Models\DocumentoPublico;
use App\Support\Api\ApiResponse;
use App\Support\Api\RespuestaDeImagen;
use App\Support\Transparencia\Subsecciones;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Documentos publicados de las diez subsecciones de transparencia (Ley 1712).
 *
 * @tags Transparencia
 */
final class DocumentoTransparenciaPublicoController extends Controller
{
    private const POR_PAGINA = 25;

    public function index(ListarDocumentosTransparenciaRequest $peticion): JsonResponse
    {
        $consulta = DocumentoPublico::query()->with('archivo');
        $this->filtrar($consulta, $peticion->validated());

        $pagina = $consulta
            ->orderByRaw('fecha_documento DESC NULLS LAST')
            ->orderByDesc('fecha_publicacion')
            ->paginate((int) $peticion->validated('per_page', self::POR_PAGINA));

        return ApiResponse::coleccion(DocumentoTransparenciaPublicoResource::collection($pagina), $pagina);
    }

    public function show(string $slug): JsonResponse
    {
        $documento = DocumentoPublico::query()->with('archivo')->where('slug', $slug)->first();
        abort_if($documento === null, 404);

        return ApiResponse::ok(new DocumentoTransparenciaPublicoResource($documento));
    }

    public function archivo(string $slug): Response
    {
        $archivo = DocumentoPublico::query()->with('archivo')->where('slug', $slug)->first()?->archivo;
        abort_if($archivo === null, 404);

        $respuesta = RespuestaDeImagen::desde($archivo, 'public, max-age=300');
        $respuesta->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_INLINE,
            $archivo->original_filename,
            $this->nombreSinCaracteresEspeciales($archivo->original_filename),
        ));

        return $respuesta;
    }

    /** Nombre en ASCII para los clientes que no leen `filename*`: sin `%`, `/` ni `\`, que la cabecera no admite. */
    private function nombreSinCaracteresEspeciales(string $nombre): string
    {
        $limpio = (string) preg_replace('/[%\/\\\\]/', '_', Str::ascii($nombre));

        return $limpio === '' ? 'documento' : $limpio;
    }

    /**
     * @param  Builder<DocumentoPublico>  $consulta
     * @param  array<string, mixed>  $filtros  Parámetros ya validados de `ListarDocumentosTransparenciaRequest`.
     */
    private function filtrar(Builder $consulta, array $filtros): void
    {
        if (isset($filtros['subseccion'])) {
            $consulta->where('subseccion', array_search($filtros['subseccion'], Subsecciones::CODIGOS, true));
        }
        if (isset($filtros['tipo'])) {
            $consulta->where('tipo_codigo', $filtros['tipo']);
        }
        if (isset($filtros['vigencia'])) {
            $consulta->where('vigencia', (int) $filtros['vigencia']);
        }
        if (isset($filtros['formato_abierto'])) {
            $consulta->where('formato_abierto', filter_var($filtros['formato_abierto'], FILTER_VALIDATE_BOOLEAN));
        }
        if (isset($filtros['q']) && $filtros['q'] !== '') {
            $consulta->where('titulo', 'ilike', '%'.addcslashes((string) $filtros['q'], '%_\\').'%');
        }
    }
}
