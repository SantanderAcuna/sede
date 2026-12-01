<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Entidad;
use App\Models\User;

/**
 * Datos institucionales: se ven, se editan y se crean entes adscritos; la raíz es única y no se elimina físicamente.
 *
 * Cada acción es un permiso propio del módulo `entidad` (ver `CatalogoPermisos`).
 */
final class EntidadPolicy extends PoliticaDeModulo
{
    protected function modulo(): string
    {
        return 'entidad';
    }

    public function viewAny(User $user): bool
    {
        return $this->puede($user, 'ver');
    }

    public function view(User $user, Entidad $entidad): bool
    {
        return $this->puede($user, 'ver');
    }

    public function create(User $user): bool
    {
        return $this->puede($user, 'crear');
    }

    public function update(User $user, Entidad $entidad): bool
    {
        return $this->puede($user, 'editar');
    }

    public function delete(User $user, Entidad $entidad): bool
    {
        return false;
    }
}
