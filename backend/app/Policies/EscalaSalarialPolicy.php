<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\EscalaSalarial;
use App\Models\User;

/** Escalas salariales: permisos del módulo `escalas`. */
final class EscalaSalarialPolicy extends PoliticaDeModulo
{
    protected function modulo(): string
    {
        return 'escalas';
    }

    public function viewAny(User $user): bool
    {
        return $this->puede($user, 'ver');
    }

    public function view(User $user, EscalaSalarial $escala): bool
    {
        return $this->puede($user, 'ver');
    }

    public function create(User $user): bool
    {
        return $this->puede($user, 'crear');
    }

    public function update(User $user, EscalaSalarial $escala): bool
    {
        return $this->puede($user, 'editar');
    }

    public function delete(User $user, EscalaSalarial $escala): bool
    {
        return $this->puede($user, 'eliminar');
    }
}
