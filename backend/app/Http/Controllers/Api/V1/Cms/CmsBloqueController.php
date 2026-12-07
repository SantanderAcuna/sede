<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\BloqueServiceInterface;
use App\Exceptions\Cms\VersionNoEditable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\GuardarBloqueRequest;
use App\Http\Requests\Cms\OrdenarBloquesRequest;
use App\Models\Cms\Bloque;
use App\Models\Cms\PaginaVersion;
use App\Models\User;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Bloques de una versión de página: lectura, alta, edición, orden y baja.
 *
 * @tags Panel · CMS
 */
final class CmsBloqueController extends Controller
{
    public function __construct(private readonly BloqueServiceInterface $bloques) {}

    public function catalogos(): JsonResponse
    {
        return ApiResponse::ok($this->bloques->catalogos());
    }

    public function index(PaginaVersion $version): JsonResponse
    {
        Gate::authorize('view', $version->pagina);

        return ApiResponse::ok($this->bloques->listar($version));
    }

    public function store(GuardarBloqueRequest $peticion, PaginaVersion $version): JsonResponse
    {
        Gate::authorize('update', $version->pagina);

        try {
            $bloque = $this->bloques->crear($version, $peticion->entrada(), $this->usuario($peticion));
        } catch (VersionNoEditable $error) {
            return ApiResponse::conflict($error->getMessage());
        }
        Huella::deSesion('bloque_creado', 'bloques', $version->id, ['tipo' => $bloque['tipo'], 'region' => $bloque['region']]);

        return ApiResponse::created($bloque, 'Bloque creado.');
    }

    public function update(GuardarBloqueRequest $peticion, Bloque $bloque): JsonResponse
    {
        Gate::authorize('update', $bloque->version->pagina);

        try {
            $actualizado = $this->bloques->actualizar($bloque, $peticion->validated(), $this->usuario($peticion));
        } catch (VersionNoEditable $error) {
            return ApiResponse::conflict($error->getMessage());
        }
        Huella::deSesion('bloque_actualizado', 'bloques', $bloque->pagina_version_id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok($actualizado, 'Bloque actualizado.');
    }

    public function destroy(Request $peticion, Bloque $bloque): JsonResponse
    {
        Gate::authorize('update', $bloque->version->pagina);

        try {
            $this->bloques->eliminar($bloque, $this->usuario($peticion));
        } catch (VersionNoEditable $error) {
            return ApiResponse::conflict($error->getMessage());
        }
        Huella::deSesion('bloque_eliminado', 'bloques', $bloque->pagina_version_id, ['tipo' => $bloque->tipo->codigo]);

        return ApiResponse::ok(null, 'Bloque eliminado.');
    }

    public function ordenar(OrdenarBloquesRequest $peticion, PaginaVersion $version): JsonResponse
    {
        Gate::authorize('update', $version->pagina);

        try {
            $bloques = $this->bloques->ordenar($version, (string) $peticion->validated('region'), $peticion->uuids(), $this->usuario($peticion));
        } catch (VersionNoEditable $error) {
            return ApiResponse::conflict($error->getMessage());
        }
        Huella::deSesion('bloques_ordenados', 'bloques', $version->id, ['region' => $peticion->validated('region')]);

        return ApiResponse::ok($bloques, 'Bloques ordenados.');
    }

    private function usuario(Request $peticion): User
    {
        /** @var User $usuario Las rutas exigen sesión. */
        $usuario = $peticion->user();

        return $usuario;
    }
}
