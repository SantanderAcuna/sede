<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\CatalogoPublicoServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Resources\DependenciaFichaResource;
use App\Http\Resources\DependenciaResource;
use App\Models\Dependencia;
use App\Support\Api\ApiResponse;
use App\Support\Api\RespuestaDeImagen;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Las dependencias públicas de la entidad: el listado liviano (selector del formulario de petición,
 * índice del sitio, directorio de servidores) y la ficha individual de cada una.
 *
 * @tags Dependencias
 */
final class DependenciaPublicaController extends Controller
{
    public function __construct(
        private readonly CatalogoPublicoServiceInterface $catalogo,
    ) {}

    /**
     * @operationId listarDependenciasPublicas
     */
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        $pagina = $this->catalogo->dependencias((int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(DependenciaResource::collection($pagina), $pagina);
    }

    /**
     * @operationId obtenerDependenciaPublica
     */
    public function show(string $uuid): JsonResponse
    {
        $dependencia = $this->catalogo->buscarDependencia($uuid);

        if ($dependencia === null) {
            return ApiResponse::notFound('Dependencia no encontrada.');
        }

        return ApiResponse::objeto(
            new DependenciaFichaResource($dependencia, $this->catalogo->conmutadorPara($dependencia)),
        );
    }

    /**
     * Imagen o logo propio de una dependencia activa; 404 si no tiene.
     */
    public function imagen(string $uuid): Response
    {
        return $this->servir($uuid, 'imagen');
    }

    /**
     * Imagen del organigrama de procedimientos de una dependencia activa; 404 si no tiene.
     */
    public function organigrama(string $uuid): Response
    {
        return $this->servir($uuid, 'organigrama');
    }

    /**
     * Foto de quien dirige una dependencia activa; 404 si no tiene.
     */
    public function responsableFoto(string $uuid): Response
    {
        return $this->servir($uuid, 'responsableFoto');
    }

    /**
     * Sirve la imagen de la relación indicada con una dirección estable (la URL firmada caduca).
     *
     * @param  string  $uuid  Dependencia a la que pertenece la imagen.
     * @param  string  $relacion  Relación de `Dependencia` hacia `file_media`.
     */
    private function servir(string $uuid, string $relacion): Response
    {
        $dependencia = Dependencia::query()->activas()->with($relacion)->where('uuid', $uuid)->first();
        $imagen = $dependencia?->getRelation($relacion);
        abort_if($imagen === null, 404);

        return RespuestaDeImagen::desde($imagen, 'public, max-age=300');
    }
}
