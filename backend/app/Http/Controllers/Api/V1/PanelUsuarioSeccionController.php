<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Contracts\Services\Cms\SeccionEditorialServiceInterface;
use App\Contracts\Services\UsuarioPanelServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\OtorgarRolEditorialRequest;
use App\Http\Resources\Cms\PermisoSeccionResource;
use App\Models\Cms\RolEditorial;
use App\Models\User;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Roles editoriales por sección de un usuario del panel.
 *
 * Forma parte de la gestión de usuarios: los permisos de `usuarios` abren la pantalla y el servicio decide, por sección,
 * quién puede otorgar o revocar.
 *
 * @tags Panel — Usuarios
 */
final class PanelUsuarioSeccionController extends Controller
{
    public function __construct(
        private readonly SeccionEditorialServiceInterface $secciones,
        private readonly UsuarioPanelServiceInterface $usuarios,
    ) {}

    public function roles(): JsonResponse
    {
        return ApiResponse::ok($this->secciones->roles()->map(
            static fn (RolEditorial $rol): array => ['codigo' => $rol->codigo, 'nombre' => $rol->nombre],
        )->values());
    }

    public function index(string $uuid): JsonResponse
    {
        $usuario = $this->usuarioONulo($uuid);
        if ($usuario === null) {
            return ApiResponse::notFound('El usuario no existe.');
        }
        Gate::authorize('view', $usuario);

        return ApiResponse::ok(PermisoSeccionResource::collection($this->secciones->listar($usuario)));
    }

    public function store(OtorgarRolEditorialRequest $peticion, string $uuid): JsonResponse
    {
        $usuario = $this->usuarioONulo($uuid);
        if ($usuario === null) {
            return ApiResponse::notFound('El usuario no existe.');
        }
        Gate::authorize('update', $usuario);

        $permiso = $this->secciones->otorgar($this->actor($peticion), $usuario, (string) $peticion->validated('pagina_uuid'), (string) $peticion->validated('rol'));
        Huella::deSesion('seccion_editorial_otorgada', 'usuarios', $usuario->id, ['pagina' => $permiso->pagina->clave, 'rol' => $permiso->rol->codigo]);

        return ApiResponse::created(new PermisoSeccionResource($permiso), 'Rol editorial otorgado.');
    }

    public function destroy(Request $peticion, string $uuid, int $permiso): JsonResponse
    {
        $usuario = $this->usuarioONulo($uuid);
        if ($usuario === null) {
            return ApiResponse::notFound('El usuario no existe.');
        }
        Gate::authorize('update', $usuario);

        $revocado = $this->secciones->revocar($this->actor($peticion), $usuario, $permiso);
        Huella::deSesion('seccion_editorial_revocada', 'usuarios', $usuario->id, ['pagina' => $revocado->pagina->clave, 'rol' => $revocado->rol->codigo]);

        return ApiResponse::ok(null, 'Rol editorial revocado.');
    }

    private function usuarioONulo(string $uuid): ?User
    {
        return $this->usuarios->porUuid($uuid);
    }

    private function actor(Request $peticion): User
    {
        /** @var User $actor Las rutas exigen sesión. */
        $actor = $peticion->user();

        return $actor;
    }
}
