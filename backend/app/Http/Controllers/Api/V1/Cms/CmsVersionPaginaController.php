<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\VersionPaginaServiceInterface;
use App\Exceptions\Cms\VersionNoEditable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\GuardarVersionPaginaRequest;
use App\Http\Requests\Cms\TransicionarVersionRequest;
use App\Http\Resources\Cms\VersionPaginaResource;
use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaVersion;
use App\Models\User;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Versiones editoriales de una página y su flujo de estados.
 *
 * @tags Panel · CMS
 */
final class CmsVersionPaginaController extends Controller
{
    public function __construct(private readonly VersionPaginaServiceInterface $versiones) {}

    public function index(Pagina $pagina): JsonResponse
    {
        Gate::authorize('view', $pagina);

        return ApiResponse::ok(VersionPaginaResource::collection($this->versiones->listar($pagina)));
    }

    public function show(Request $peticion, PaginaVersion $version): JsonResponse
    {
        Gate::authorize('view', $version->pagina);

        return ApiResponse::ok(new VersionPaginaResource($this->versiones->detalle($version, $this->usuario($peticion))));
    }

    public function store(GuardarVersionPaginaRequest $peticion, Pagina $pagina): JsonResponse
    {
        Gate::authorize('update', $pagina);
        $version = $this->versiones->crear($pagina, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('version_creada', 'versiones', $version->id, ['idioma' => $version->idioma->codigo, 'numero' => $version->numero_version]);

        return ApiResponse::created(new VersionPaginaResource($version), 'Versión creada en borrador.');
    }

    public function update(GuardarVersionPaginaRequest $peticion, PaginaVersion $version): JsonResponse
    {
        Gate::authorize('update', $version->pagina);

        try {
            $version = $this->versiones->actualizar($version, $peticion->validated(), $this->usuario($peticion));
        } catch (VersionNoEditable $error) {
            return ApiResponse::conflict($error->getMessage());
        }
        Huella::deSesion('version_actualizada', 'versiones', $version->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok(new VersionPaginaResource($version), 'Versión actualizada.');
    }

    public function transicionar(TransicionarVersionRequest $peticion, PaginaVersion $version): JsonResponse
    {
        Gate::authorize('update', $version->pagina);
        $origen = $version->estado->codigo;
        $version = $this->versiones->transicionar($version, $peticion->entrada(), $this->usuario($peticion));
        Huella::deSesion('version_transicion', 'versiones', $version->id, ['de' => $origen, 'a' => $version->estado->codigo]);

        return ApiResponse::ok(new VersionPaginaResource($version), 'Estado de la versión actualizado.');
    }

    private function usuario(Request $peticion): User
    {
        /** @var User $usuario Las rutas exigen sesión. */
        $usuario = $peticion->user();

        return $usuario;
    }
}
