<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Contacto;
use App\Models\User;

/**
 * Contactos de la entidad.
 *
 * Cada acción es un permiso propio del módulo `contactos` (ver `CatalogoPermisos`).
 */
final class ContactoPolicy extends PoliticaDeModulo
{
    protected function modulo(): string
    {
        return 'contactos';
    }

    public function viewAny(User $user): bool
    {
        return $this->puede($user, 'ver');
    }

    public function view(User $user, Contacto $contacto): bool
    {
        return $this->puede($user, 'ver');
    }

    public function create(User $user): bool
    {
        return $this->puede($user, 'crear');
    }

    public function update(User $user, Contacto $contacto): bool
    {
        return $this->puede($user, 'editar');
    }

    public function delete(User $user, Contacto $contacto): bool
    {
        return $this->puede($user, 'eliminar');
    }
}
