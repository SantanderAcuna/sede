<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Idioma;
use App\Models\Cms\Medio;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoMedio;
use Illuminate\Pagination\LengthAwarePaginator;

/** Acceso a las fichas de la mediateca de un sitio y a los lugares donde se usan. */
interface MedioRepositoryInterface
{
    /**
     * Los medios del sitio, los más recientes primero.
     *
     * @param  string|null  $texto  Busca en el nombre y en el texto alternativo.
     * @param  string|null  $tipo  Código del tipo de medio para filtrar.
     * @return LengthAwarePaginator<int, Medio>
     */
    public function deSitio(Sitio $sitio, ?string $texto, ?string $tipo, int $porPagina): LengthAwarePaginator;

    /** Devuelve la ficha con su tipo, su idioma y su archivo cargados. */
    public function conRelaciones(Medio $medio): Medio;

    /** La ficha de ese sitio cuyo archivo tiene ese hash, o `null`. */
    public function deSitioPorHash(Sitio $sitio, string $hash): ?Medio;

    /**
     * @param  array<string, mixed>  $campos  Columnas de `cms.medio`.
     */
    public function crear(array $campos): Medio;

    /**
     * @param  array<string, mixed>  $campos  Solo las columnas que cambian.
     */
    public function actualizar(Medio $medio, array $campos): Medio;

    public function eliminar(Medio $medio): void;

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
