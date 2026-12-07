<?php

declare(strict_types=1);

namespace App\Services\Cms;

use App\Contracts\Repositories\Cms\SitioRepositoryInterface;
use App\Contracts\Services\Cms\SitioServiceInterface;
use Illuminate\Database\Eloquent\Collection;

/** Casos de uso de los sitios del CMS. */
final class SitioService implements SitioServiceInterface
{
    public function __construct(private readonly SitioRepositoryInterface $repositorio) {}

    /**
     * {@inheritDoc}
     */
    public function listar(): Collection
    {
        return $this->repositorio->todos();
    }
}
