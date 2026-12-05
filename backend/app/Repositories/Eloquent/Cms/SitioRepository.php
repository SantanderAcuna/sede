<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent\Cms;

use App\Contracts\Repositories\Cms\SitioRepositoryInterface;
use App\Models\Cms\Sitio;
use Illuminate\Database\Eloquent\Collection;

/** Implementación Eloquent de los sitios del CMS. */
final class SitioRepository implements SitioRepositoryInterface
{
    /**
     * {@inheritDoc}
     */
    public function todos(): Collection
    {
        return Sitio::query()->orderByRaw('dependencia_id IS NOT NULL')->orderBy('nombre')->get();
    }
}
