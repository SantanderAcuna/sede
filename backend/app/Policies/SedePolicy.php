<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Sede;
use App\Models\User;

/**
 * Contactos de la entidad.
 *
 * Cada acción es un permiso propio del módulo `sedes` (ver `CatalogoPermisos`).
 */
final class SedePolicy extends PoliticaDeModulo
{
    protected function modulo(): string
    {
        return 'sedes';
    }

    public function viewAny(User $user): bool
    {
        return $this->puede($user, 'ver');
    }

    public function view(User $user, Sede $sede): bool
    {
        return $this->puede($user, 'ver');
    }

    public function create(User $user): bool
    {
        return $this->puede($user, 'crear');
    }

    public function update(User $user, Sede $sede): bool
    {
        return $this->puede($user, 'editar');
    }

    public function delete(User $user, Sede $sede): bool
    {
        return $this->puede($user, 'eliminar');
    }
}
