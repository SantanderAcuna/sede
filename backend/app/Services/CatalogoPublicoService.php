<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Repositories\CatalogoPublicoRepositoryInterface;
use App\Contracts\Services\CatalogoPublicoServiceInterface;
use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Sede;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Servicio de los catálogos públicos: solo orquesta el repositorio.
 */
final class CatalogoPublicoService implements CatalogoPublicoServiceInterface
{
    public function __construct(
        private readonly CatalogoPublicoRepositoryInterface $repositorio,
    ) {}

    /** @return LengthAwarePaginator<int, Dependencia> */
    public function dependencias(int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->dependencias($porPagina);
    }

    /** @return LengthAwarePaginator<int, Sede> */
    public function sedes(int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->sedes($porPagina);
    }

    /** @return LengthAwarePaginator<int, Contacto> */
    public function contactos(int $porPagina): LengthAwarePaginator
    {
        return $this->repositorio->contactos($porPagina);
    }
}
