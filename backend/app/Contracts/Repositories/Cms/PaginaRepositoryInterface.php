<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Idioma;
use App\Models\Cms\Pagina;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoPagina;
use Illuminate\Database\Eloquent\Collection;

/** Acceso a las páginas del árbol de un sitio y a los catálogos que las describen. */
interface PaginaRepositoryInterface
{
    /**
     * Las páginas de un sitio con su tipo, su padre y sus rutas, ordenadas por posición.
     *
     * @return Collection<int, Pagina>
     */
    public function deSitio(Sitio $sitio): Collection;

    /** La página de ese sitio con ese uuid, o `null` si no existe en él. */
    public function delSitioPorUuid(Sitio $sitio, string $uuid): ?Pagina;

    /** Devuelve la página con su tipo, su padre y sus rutas cargados. */
    public function conRelaciones(Pagina $pagina): Pagina;

    /**
     * @param  array<string, mixed>  $campos  Columnas de `cms.pagina`.
     */
    public function crear(array $campos): Pagina;

    /**
     * @param  array<string, mixed>  $campos  Solo las columnas que cambian.
     */
    public function actualizar(Pagina $pagina, array $campos): Pagina;

    /** El tipo de página activo con ese código, o `null`. */
    public function tipoActivoPorCodigo(string $codigo): ?TipoPagina;

    /**
     * Los tipos de página activos, para el formulario.
     *
     * @return Collection<int, TipoPagina>
     */
    public function tiposActivos(): Collection;

    /**
     * Los idiomas activos, para el formulario.
     *
     * @return Collection<int, Idioma>
     */
    public function idiomasActivos(): Collection;
}
