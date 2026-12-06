<?php

declare(strict_types=1);

namespace App\Support\Cms;

use App\Contracts\Repositories\Cms\VersionPaginaRepositoryInterface;
use App\Models\Cms\Pagina;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/**
 * Decide qué roles editoriales tiene un usuario sobre una página.
 *
 * Los permisos de Spatie abren las pantallas; el rol editorial (editor, revisor, aprobador, administrador de contenido)
 * se asigna por sección en `cms.permiso_seccion` y alcanza a la página y a todas sus descendientes. Los roles `admin` y
 * `super-admin` de Spatie actúan como administrador de contenido y tienen los cuatro roles en todo el sitio (D-35): sin
 * el segundo, nadie podría otorgar el primer rol editorial, porque otorgarlo exige tener ya uno.
 */
final class AutorizadorEditorial
{
    /** Roles de Spatie que actúan como administrador de contenido en todo el sitio. */
    private const ROLES_ADMINISTRADORES = ['admin', 'super-admin'];

    private const ROLES_EDITORIALES = ['editor', 'revisor', 'aprobador', 'administrador_contenido'];

    public function __construct(private readonly VersionPaginaRepositoryInterface $repositorio) {}

    /**
     * @return list<string> Códigos de `cms.rol_editorial` que el usuario tiene sobre la página.
     */
    public function rolesDe(User $usuario, Pagina $pagina): array
    {
        if ($usuario->hasAnyRole(self::ROLES_ADMINISTRADORES)) {
            return self::ROLES_EDITORIALES;
        }

        return $this->repositorio->rolesEditoriales($usuario->id, $pagina);
    }

    /**
     * @param  list<string>  $aceptados  Roles editoriales que sirven para lo que se intenta; basta uno.
     *
     * @throws AuthorizationException Si el usuario no tiene ninguno de ellos en la sección de la página.
     */
    public function exigir(User $usuario, Pagina $pagina, array $aceptados): void
    {
        if (array_intersect($aceptados, $this->rolesDe($usuario, $pagina)) === []) {
            throw new AuthorizationException('No tienes el rol editorial que exige este paso en la sección de la página.');
        }
    }
}
