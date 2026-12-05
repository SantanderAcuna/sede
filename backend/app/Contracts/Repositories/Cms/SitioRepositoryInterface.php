<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Sitio;
use Illuminate\Database\Eloquent\Collection;

/** Acceso a los sitios del CMS (el principal y los micrositios de las dependencias). */
interface SitioRepositoryInterface
{
    /**
     * Todos los sitios, el principal primero.
     *
     * @return Collection<int, Sitio>
     */
    public function todos(): Collection;
}
