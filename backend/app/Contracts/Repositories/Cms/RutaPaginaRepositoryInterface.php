<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Idioma;
use App\Models\Cms\PaginaRuta;

/** Acceso a las rutas (slugs por idioma) de las páginas. */
interface RutaPaginaRepositoryInterface
{
    /** El idioma activo con ese código, o `null`. */
    public function idiomaActivoPorCodigo(string $codigo): ?Idioma;

    /** Cuántas rutas tiene la página en ese idioma. */
    public function contarDeLaPagina(int $paginaId, int $idiomaId): int;

    /** Deja de ser canónica toda ruta de la página en ese idioma, salvo la indicada (si se indica). */
    public function quitarCanonicas(int $paginaId, int $idiomaId, ?int $exceptoId = null): void;

    /**
     * @param  array<string, mixed>  $campos  Columnas de `cms.pagina_ruta`.
     */
    public function crear(array $campos): PaginaRuta;

    /**
     * @param  array<string, mixed>  $campos  Solo las columnas que cambian.
     */
    public function actualizar(PaginaRuta $ruta, array $campos): PaginaRuta;

    public function eliminar(PaginaRuta $ruta): void;
}
