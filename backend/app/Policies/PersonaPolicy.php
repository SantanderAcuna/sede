<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Persona;
use App\Models\User;

/** Servidores públicos: permisos del módulo `servidores`. */
final class PersonaPolicy extends PoliticaDeModulo
{
    protected function modulo(): string
    {
        return 'servidores';
    }

    public function viewAny(User $user): bool
    {
        return $this->puede($user, 'ver');
    }

    public function view(User $user, Persona $persona): bool
    {
        return $this->puede($user, 'ver');
    }

    public function create(User $user): bool
    {
        return $this->puede($user, 'crear');
    }

    public function update(User $user, Persona $persona): bool
    {
        return $this->puede($user, 'editar');
    }

    public function delete(User $user, Persona $persona): bool
    {
        return $this->puede($user, 'eliminar');
    }
}
