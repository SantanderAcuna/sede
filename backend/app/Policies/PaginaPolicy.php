<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Cms\Pagina;
use App\Models\User;

/** Páginas del CMS: permisos del módulo `paginas` (abren la pantalla; el rol editorial por sección decide las transiciones). */
final class PaginaPolicy extends PoliticaDeModulo
{
    protected function modulo(): string
    {
        return 'paginas';
    }

    public function viewAny(User $user): bool
    {
        return $this->puede($user, 'ver');
    }

    public function view(User $user, Pagina $pagina): bool
    {
        return $this->puede($user, 'ver');
    }

    public function create(User $user): bool
    {
        return $this->puede($user, 'crear');
    }

    public function update(User $user, Pagina $pagina): bool
    {
        return $this->puede($user, 'editar');
    }
}
