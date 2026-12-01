<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HojaVidaPublicada;
use App\Models\User;

/** Hojas de vida de aspirantes: permisos del módulo `hojasvida`. */
final class HojaVidaPublicadaPolicy extends PoliticaDeModulo
{
    protected function modulo(): string
    {
        return 'hojasvida';
    }

    public function viewAny(User $user): bool
    {
        return $this->puede($user, 'ver');
    }

    public function view(User $user, HojaVidaPublicada $hoja): bool
    {
        return $this->puede($user, 'ver');
    }

    public function create(User $user): bool
    {
        return $this->puede($user, 'crear');
    }

    public function update(User $user, HojaVidaPublicada $hoja): bool
    {
        return $this->puede($user, 'editar');
    }

    public function delete(User $user, HojaVidaPublicada $hoja): bool
    {
        return $this->puede($user, 'eliminar');
    }
}
