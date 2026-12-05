<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\Models\Cms\Sitio;
use Illuminate\Database\Eloquent\Collection;

/** Casos de uso de los sitios del CMS. */
interface SitioServiceInterface
{
    /**
     * Los sitios que el panel puede editar, el principal primero.
     *
     * @return Collection<int, Sitio>
     */
    public function listar(): Collection;
}
