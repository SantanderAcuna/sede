<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\BusquedaServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\BuscarTransparenciaRequest;
use App\Http\Resources\TransparenciaDocumentoResource;
use App\Models\Menu;
use App\Support\Api\ApiResponse;
use App\Support\Transparencia\Subsecciones;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Los dos primeros endpoints públicos de transparencia.
 *
 * `subsecciones` lee el menú lateral administrado; `buscar` reutiliza el índice de trámites y
 * políticas. No hay todavía una tabla de documentos de transparencia: las secciones sin contenido
 * indexado devuelven una página vacía, no resultados inventados.
 */
final class TransparenciaController extends Controller
{
    public function __construct(private readonly BusquedaServiceInterface $busqueda) {}

    /**
     * Las 10 subsecciones obligatorias, en el orden de la matriz ITA.
     */
    public function subsecciones(): JsonResponse
    {
        $raiz = Menu::query()->where('slug', 'transparencia-indice')->first();

        if ($raiz === null) {
            return ApiResponse::ok([]);
        }

        $items = $raiz->hijos()
            ->where('activo', true)
            ->whereNull('retirado_en')
            ->where('visible', true)
            ->orderBy('orden')
            ->get()
            ->map(static fn (Menu $menu): ?array => Subsecciones::desdeMenu($menu))
            ->filter()
            ->values()
            ->all();

        return ApiResponse::ok($items);
    }

    /**
     * Búsqueda en el contenido indexado; el filtro `subseccion` se traduce al tipo del índice.
     */
    public function buscar(BuscarTransparenciaRequest $peticion): JsonResponse
    {
        $texto = $peticion->texto();

        if (! $peticion->seccionSoportada()) {
            $vacia = new LengthAwarePaginator(
                [],
                0,
                $peticion->porPagina(),
                $peticion->pagina(),
                ['path' => $peticion->url()],
            );

            return ApiResponse::coleccion(
                TransparenciaDocumentoResource::collection($vacia),
                $vacia,
                ['termino' => $texto],
            );
        }

        $pagina = $this->busqueda->buscar(
            $texto,
            $peticion->tipo(),
            $peticion->pagina(),
            $peticion->porPagina(),
        );

        return ApiResponse::coleccion(
            TransparenciaDocumentoResource::collection($pagina),
            $pagina,
            ['termino' => $texto],
        );
    }
}
