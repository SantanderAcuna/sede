<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\DocumentoTransparenciaServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListarDocumentosTransparenciaRequest;
use App\Http\Resources\DocumentoTransparenciaPublicoResource;
use App\Support\Api\ApiResponse;
use App\Support\Api\RespuestaDeImagen;
use App\Support\Archivos\TiposDeArchivo;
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
    public function __construct(private readonly DocumentoTransparenciaServiceInterface $documentos) {}

    public function index(ListarDocumentosTransparenciaRequest $peticion): JsonResponse
    {
        $pagina = $this->documentos->listar($peticion->filtros(), $peticion->porPagina());

        return ApiResponse::coleccion(DocumentoTransparenciaPublicoResource::collection($pagina), $pagina);
    }

    public function show(string $slug): JsonResponse
    {
        return ApiResponse::ok(new DocumentoTransparenciaPublicoResource($this->documentos->obtener($slug)));
    }

    public function archivo(string $slug): Response
    {
        $archivo = $this->documentos->archivoDe($slug);

        $respuesta = RespuestaDeImagen::desde($archivo, 'public, max-age=300');
        $respuesta->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            TiposDeArchivo::seMuestraEnLinea($archivo->mime_type) ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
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
}
