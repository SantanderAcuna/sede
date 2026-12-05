<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Bloque;
use App\Models\Cms\PaginaVersion;
use Illuminate\Database\Eloquent\Collection;
use stdClass;

/** Acceso a los bloques de una versión y a las tablas de sus subtipos. */
interface BloqueRepositoryInterface
{
    /**
     * Los bloques de la versión con su tipo y su región, por región y orden.
     *
     * @return Collection<int, Bloque>
     */
    public function deLaVersion(PaginaVersion $version): Collection;

    /** Devuelve el bloque con su versión (y la página de esta), su tipo y su región cargados. */
    public function conRelaciones(Bloque $bloque): Bloque;

    /**
     * @param  array<string, mixed>  $campos  Columnas de `cms.bloque`.
     */
    public function crear(array $campos): Bloque;

    /**
     * @param  array<string, mixed>  $campos  Solo las columnas que cambian.
     */
    public function actualizar(Bloque $bloque, array $campos): Bloque;

    /** Elimina el bloque; la base elimina con él su subtipo y sus hijos. */
    public function eliminar(Bloque $bloque): void;

    /** Posición que le toca a un bloque nuevo al final de esa región de la versión (empieza en 0). */
    public function siguienteOrden(int $versionId, int $regionId): int;

    /**
     * Fija el orden de los bloques de una región.
     *
     * @param  list<int>  $idsEnOrden  Todos los bloques de la región, en el orden que deben quedar.
     */
    public function reordenar(int $versionId, int $regionId, array $idsEnOrden): void;

    /**
     * Guarda la fila del subtipo del bloque, sustituyendo la que hubiera.
     *
     * @param  array<string, mixed>  $fila  Columnas del subtipo, sin `bloque_id`.
     * @return int Identificador de la fila del subtipo.
     */
    public function guardarSubtipo(string $tabla, int $bloqueId, array $fila): int;

    /** La fila del subtipo del bloque, o `null` si el tipo no tiene contenido propio. */
    public function subtipoDe(string $tabla, int $bloqueId): ?stdClass;

    /**
     * Sustituye los hijos de una fila de subtipo.
     *
     * @param  list<array<string, mixed>>  $filas
     */
    public function guardarHijos(string $tabla, string $columna, int $padreId, array $filas): void;

    /**
     * Los hijos de una fila de subtipo, por orden.
     *
     * @return list<stdClass>
     */
    public function hijosDe(string $tabla, string $columna, int $padreId): array;
}
