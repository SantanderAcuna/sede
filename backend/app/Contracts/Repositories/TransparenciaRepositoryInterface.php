<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;

/**
 * Acceso a las subsecciones de transparencia.
 *
 * La lista vive en el menú lateral administrado; este contrato aísla al servicio de Eloquent y
 * permite probar la lógica de las diez secciones sin tocar la base.
 */
interface TransparenciaRepositoryInterface
{
    /**
     * Las diez secciones publicadas del menú lateral, en orden.
     *
     * @return Collection<int, Menu>
     */
    public function subsecciones(): Collection;
}
