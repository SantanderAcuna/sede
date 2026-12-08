<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\LecturaPublicaServiceInterface;
use App\Exceptions\Cms\PaginaMovida;
use App\Exceptions\Cms\PaginaRetirada;
use App\Http\Controllers\Controller;
use App\Support\Api\ApiResponse;
use App\Support\Api\RespuestaDeImagen;
use App\Support\Archivos\TiposDeArchivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lectura pública del CMS: lo que el sitio muestra a la ciudadanía.
 *
 * Todo se pide por la clave del sitio (`principal` o el slug de un micrositio). Solo sale contenido publicado y vigente.
 *
 * @tags CMS · Lectura pública
 */
final class CmsPublicoController extends Controller
{
    private const IDIOMA_POR_OMISION = 'es-CO';

    private const CACHE_DE_ARCHIVOS = 'public, max-age=300';

    public function __construct(private readonly LecturaPublicaServiceInterface $lectura) {}

    public function pagina(Request $peticion, string $sitio, string $slug): JsonResponse
    {
        $idioma = $this->idioma($peticion);

        try {
            return ApiResponse::ok($this->lectura->pagina($sitio, $slug, $idioma));
        } catch (PaginaMovida $movida) {
            $destino = "/api/v1/cms/{$sitio}/paginas/{$movida->slugCanonico}?idioma={$idioma}";

            return ApiResponse::ok(['slug_canonico' => $movida->slugCanonico], $movida->getMessage())
                ->setStatusCode(Response::HTTP_MOVED_PERMANENTLY)
                ->header('Location', $destino);
        } catch (PaginaRetirada $retirada) {
            return ApiResponse::error($retirada->getMessage(), Response::HTTP_GONE);
        }
    }

    public function mapa(Request $peticion, string $sitio): JsonResponse
    {
        return ApiResponse::ok($this->lectura->mapa($sitio, $this->idioma($peticion)));
    }

    public function menu(Request $peticion, string $sitio, string $ubicacion): JsonResponse
    {
        return ApiResponse::ok($this->lectura->menu($sitio, $ubicacion, $this->idioma($peticion)));
    }

    public function pie(string $sitio): JsonResponse
    {
        return ApiResponse::ok($this->lectura->pie($sitio));
    }

    public function avisos(Request $peticion, string $sitio): JsonResponse
    {
        $ubicacion = $peticion->query('ubicacion');

        return ApiResponse::ok($this->lectura->avisos($sitio, is_string($ubicacion) && $ubicacion !== '' ? $ubicacion : null));
    }

    public function redireccion(Request $peticion, string $sitio): JsonResponse
    {
        $datos = $peticion->validate(['origen' => ['required', 'string', 'max:1000']]);

        return ApiResponse::ok($this->lectura->redireccion($sitio, (string) $datos['origen']));
    }

    public function archivoDeMedio(string $uuid): Response
    {
        $archivo = $this->lectura->archivoDeMedio($uuid);

        $respuesta = RespuestaDeImagen::desde($archivo, self::CACHE_DE_ARCHIVOS);
        $respuesta->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            TiposDeArchivo::seMuestraEnLinea($archivo->mime_type) ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT,
            $archivo->original_filename,
            Str::ascii((string) preg_replace('/[%\/\\\\]/', '_', $archivo->original_filename)),
        ));

        return $respuesta;
    }

    public function varianteDeMedio(string $uuid, string $sufijo): Response
    {
        $variante = $this->lectura->varianteDeMedio($uuid, $sufijo);

        return RespuestaDeImagen::desdeDisco((string) $variante->disco, (string) $variante->ruta, 'image/'.$variante->formato, (int) $variante->bytes, "{$uuid}/{$sufijo}", self::CACHE_DE_ARCHIVOS);
    }

    private function idioma(Request $peticion): string
    {
        $datos = $peticion->validate(['idioma' => ['sometimes', 'string', 'regex:/^[a-z]{2,3}(-[A-Za-z]{2,4})?$/']]);

        return (string) ($datos['idioma'] ?? self::IDIOMA_POR_OMISION);
    }
}
