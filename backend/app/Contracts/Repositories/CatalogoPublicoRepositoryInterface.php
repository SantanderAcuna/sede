<?php

declare(strict_types=1);

namespace App\Contracts\Repositories;

use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Sede;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Acceso a datos de los catálogos públicos de la Fase 1.
 */
interface CatalogoPublicoRepositoryInterface
{
    /** @return LengthAwarePaginator<int, Dependencia> */
    public function dependencias(int $porPagina): LengthAwarePaginator;

    /**
     * Una dependencia activa con todo lo que muestra su vista individual.
     *
     * @param  string  $uuid  Identificador público de la dependencia.
     * @return Dependencia|null `null` si no existe o la Entidad la retiró; si no, con su entidad, sus
     *                          ancestros, sus dependencias hijas activas y sus contactos vigentes ya cargados.
     */
    public function buscarDependencia(string $uuid): ?Dependencia;

    /** @return string Teléfono fijo del conmutador de la Alcaldía, o cadena vacía si no se ha publicado. */
    public function conmutadorDeLaEntidad(): string;

    /** @return LengthAwarePaginator<int, Sede> */
    public function sedes(int $porPagina): LengthAwarePaginator;

    /** @return LengthAwarePaginator<int, Contacto> */
    public function contactos(int $porPagina): LengthAwarePaginator;
}
