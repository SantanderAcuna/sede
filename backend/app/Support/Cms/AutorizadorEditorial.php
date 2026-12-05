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
 * se asigna por sección en `cms.permiso_seccion` y alcanza a la página y a todas sus descendientes. El rol `admin`
 * de Spatie actúa como administrador de contenido y tiene los cuatro roles en todo el sitio (D-35).
 */
final class AutorizadorEditorial
{
    private const ROL_ADMINISTRADOR = 'admin';

    private const ROLES_EDITORIALES = ['editor', 'revisor', 'aprobador', 'administrador_contenido'];

    public function __construct(private readonly VersionPaginaRepositoryInterface $repositorio) {}

    /**
     * @return list<string> Códigos de `cms.rol_editorial` que el usuario tiene sobre la página.
     */
    public function rolesDe(User $usuario, Pagina $pagina): array
    {
        if ($usuario->hasRole(self::ROL_ADMINISTRADOR)) {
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
