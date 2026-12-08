<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Idioma;
use App\Models\Cms\Medio;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoMedio;
use App\Support\Cms\FiltrosDeMedios;
use Illuminate\Pagination\LengthAwarePaginator;

/** Acceso a las fichas de la mediateca de un sitio y a los lugares donde se usan. */
interface MedioRepositoryInterface
{
    /**
     * Los medios del sitio, filtrados y en el orden que pida `$filtros` (por omisión, los más recientes primero).
     *
     * @param  FiltrosDeMedios  $filtros  Texto a buscar en el nombre y el texto alternativo, tipo y orden; el orden desempata siempre por `id`.
     * @return LengthAwarePaginator<int, Medio>
     */
    public function deSitio(Sitio $sitio, FiltrosDeMedios $filtros, int $porPagina): LengthAwarePaginator;

    /** Devuelve la ficha con su tipo, su idioma y su archivo cargados. */
    public function conRelaciones(Medio $medio): Medio;

    /** La ficha de ese sitio cuyo archivo tiene ese hash, o `null`. */
    public function deSitioPorHash(Sitio $sitio, string $hash): ?Medio;

    /**
     * @param  array<string, mixed>  $campos  Columnas de `cms.medio`.
     */
    public function crear(array $campos): Medio;

    /**
     * Registra una variante del medio; si ya hay una con ese sufijo, la reemplaza.
     *
     * @param  array<string, mixed>  $campos  `sufijo`, `ruta`, `formato`, `ancho_px`, `alto_px` y `bytes`.
     */
    public function agregarVariante(Medio $medio, array $campos): void;

    /**
     * Imágenes activas que todavía no tienen ninguna variante, de las más antiguas a las más nuevas.
     *
     * @param  int  $limite  Cuántas devolver como máximo.
     * @return list<Medio>
     */
    public function imagenesSinVariantes(int $limite): array;

    /**
     * @param  array<string, mixed>  $campos  Solo las columnas que cambian.
     */
    public function actualizar(Medio $medio, array $campos): Medio;

    /**
     * Dónde se usa el medio: cada tabla y columna que lo referencia con cuántas filas.
     *
     * Se descubre de las claves foráneas de la base, así que un uso nuevo se cuenta sin tocar este código.
     *
     * @return list<array{tabla: string, columna: string, cantidad: int}>
     */
    public function usosDe(Medio $medio): array;

    /** El tipo de medio con ese código, o `null`. */
    public function tipoPorCodigo(string $codigo): ?TipoMedio;

    /** El idioma activo con ese código, o `null`. */
    public function idiomaActivoPorCodigo(string $codigo): ?Idioma;
}
