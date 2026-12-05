<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\RutaPaginaServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\GuardarRutaPaginaRequest;
use App\Http\Resources\Cms\RutaPaginaResource;
use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaRuta;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Rutas (slugs por idioma) de una página.
 *
 * @tags Panel · CMS
 */
final class CmsRutaPaginaController extends Controller
{
    public function __construct(private readonly RutaPaginaServiceInterface $rutas) {}

    public function store(GuardarRutaPaginaRequest $peticion, Pagina $pagina): JsonResponse
    {
        Gate::authorize('update', $pagina);
        $ruta = $this->rutas->crear($pagina, $peticion->entrada(), $peticion->user()?->id);
        Huella::deSesion('ruta_creada', 'rutas', $ruta->id, ['campos' => ['slug', 'idioma']]);

        return ApiResponse::created(new RutaPaginaResource($ruta), 'Ruta creada.');
    }

    public function update(GuardarRutaPaginaRequest $peticion, PaginaRuta $ruta): JsonResponse
    {
        Gate::authorize('update', $ruta->pagina);
        $ruta = $this->rutas->actualizar($ruta, $peticion->entrada(), $peticion->user()?->id);
        Huella::deSesion('ruta_actualizada', 'rutas', $ruta->id, ['campos' => ['slug', 'es_canonica']]);

        return ApiResponse::ok(new RutaPaginaResource($ruta), 'Ruta actualizada.');
    }

    public function destroy(PaginaRuta $ruta): JsonResponse
    {
        Gate::authorize('update', $ruta->pagina);
        $this->rutas->eliminar($ruta);
        Huella::deSesion('ruta_eliminada', 'rutas', $ruta->id, ['campos' => ['slug']]);

        return ApiResponse::ok(null, 'Ruta eliminada.');
    }
}
