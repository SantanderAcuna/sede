<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Aviso;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoAviso;
use Illuminate\Pagination\LengthAwarePaginator;

/** Acceso a los avisos de un sitio. */
interface AvisoRepositoryInterface
{
    /**
     * Los avisos del sitio, los más recientes primero.
     *
     * @param  string|null  $estado  `vigente`, `programado`, `vencido`, `oculto` o `retirado`; `null` trae todos.
     * @return LengthAwarePaginator<int, Aviso>
     */
    public function deSitio(Sitio $sitio, ?string $estado, int $porPagina): LengthAwarePaginator;

    /** Devuelve el aviso con su tipo cargado. */
    public function conRelaciones(Aviso $aviso): Aviso;

    /** El tipo de aviso activo con ese código, o `null` si no existe. */
    public function tipoPorCodigo(string $codigo): ?TipoAviso;

    /**
     * @param  array<string, mixed>  $campos  Columnas de `cms.aviso_sitio`.
     */
    public function crear(array $campos): Aviso;

    /**
     * @param  array<string, mixed>  $campos  Solo las columnas que cambian.
     */
    public function actualizar(Aviso $aviso, array $campos): Aviso;
}
