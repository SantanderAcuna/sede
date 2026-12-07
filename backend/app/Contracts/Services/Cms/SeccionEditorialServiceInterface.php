<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\Models\Cms\PermisoSeccion;
use App\Models\Cms\RolEditorial;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Roles editoriales por sección: quién puede dar qué paso del flujo en qué parte del árbol de páginas.
 *
 * Complementa a los roles de Spatie, que abren las pantallas. Para evitar la escalada de privilegios, solo puede otorgar
 * o revocar un rol sobre una sección quien es administrador de contenido de ella (el rol `admin` lo es en todo el sitio).
 */
interface SeccionEditorialServiceInterface
{
    /**
     * @return Collection<int, PermisoSeccion> Los roles editoriales del usuario, por página.
     */
    public function listar(User $usuario): Collection;

    /**
     * @return Collection<int, RolEditorial> Los roles editoriales disponibles.
     */
    public function roles(): Collection;

    /**
     * Otorga a `$usuario` un rol editorial sobre la sección cuya raíz es esa página.
     *
     * @param  User  $actor  Quien otorga.
     * @param  string  $paginaUuid  Página raíz de la sección; el rol alcanza también a sus descendientes.
     * @param  string  $rolCodigo  Código del rol editorial.
     *
     * @throws AuthorizationException Si el actor no es administrador de contenido de esa sección.
     * @throws ValidationException Si la página o el rol no existen, o el usuario ya lo tiene.
     */
    public function otorgar(User $actor, User $usuario, string $paginaUuid, string $rolCodigo): PermisoSeccion;

    /**
     * Quita un rol editorial a `$usuario`.
     *
     * @throws AuthorizationException Si el actor no es administrador de contenido de esa sección.
     * @throws ValidationException Si el permiso no es de ese usuario.
     */
    public function revocar(User $actor, User $usuario, int $permisoId): PermisoSeccion;
}
