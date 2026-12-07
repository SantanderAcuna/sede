<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Redireccion;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoRedireccion;
use Illuminate\Pagination\LengthAwarePaginator;

/** Acceso a las redirecciones de un sitio. */
interface RedireccionRepositoryInterface
{
    /**
     * Las redirecciones del sitio, ordenadas por dirección de origen.
     *
     * @param  string|null  $texto  Busca en el origen y en el destino.
     * @param  string|null  $tipo  Código del tipo de redirección para filtrar.
     * @param  bool|null  $activa  `true` solo las activas, `false` solo las apagadas, `null` todas.
     * @return LengthAwarePaginator<int, Redireccion>
     */
    public function deSitio(Sitio $sitio, ?string $texto, ?string $tipo, ?bool $activa, int $porPagina): LengthAwarePaginator;

    /** Devuelve la redirección con su tipo cargado. */
    public function conRelaciones(Redireccion $redireccion): Redireccion;

    /** El tipo de redirección activo con ese código, o `null` si no existe. */
    public function tipoPorCodigo(string $codigo): ?TipoRedireccion;

    /** La redirección del sitio con ese origen exacto (activa o no), o `null`. */
    public function deSitioPorOrigen(int $sitioId, string $origen): ?Redireccion;

    /**
     * @param  array<string, mixed>  $campos  Columnas de `cms.redireccion`.
     */
    public function crear(array $campos): Redireccion;

    /**
     * @param  array<string, mixed>  $campos  Solo las columnas que cambian.
     */
    public function actualizar(Redireccion $redireccion, array $campos): Redireccion;

    public function eliminar(Redireccion $redireccion): void;
}
