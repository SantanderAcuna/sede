<?php

declare(strict_types=1);

namespace App\Contracts\Services;

use App\Models\Contacto;
use App\Models\Dependencia;
use App\Models\Sede;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Catálogos públicos de la Fase 1 para el sitio.
 */
interface CatalogoPublicoServiceInterface
{
    /** @return LengthAwarePaginator<int, Dependencia> */
    public function dependencias(int $porPagina): LengthAwarePaginator;

    /**
     * La ficha pública de una dependencia.
     *
     * @param  string  $uuid  Identificador público de la dependencia.
     * @return Dependencia|null `null` si no existe o fue retirada: el llamador responde 404.
     */
    public function buscarDependencia(string $uuid): ?Dependencia;

    /** @return string Conmutador que atiende a esa dependencia; vacío para las entidades adscritas, que tienen el suyo. */
    public function conmutadorPara(Dependencia $dependencia): string;

    /** @return LengthAwarePaginator<int, Sede> */
    public function sedes(int $porPagina): LengthAwarePaginator;

    /** @return LengthAwarePaginator<int, Contacto> */
    public function contactos(int $porPagina): LengthAwarePaginator;
}
