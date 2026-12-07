<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\EstadoContenido;
use App\Models\Cms\Idioma;
use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaVersion;
use Illuminate\Database\Eloquent\Collection;

/** Acceso a las versiones de una página, al flujo de estados y a los roles editoriales por sección. */
interface VersionPaginaRepositoryInterface
{
    /**
     * Las versiones de la página, de la más reciente a la más antigua.
     *
     * @return Collection<int, PaginaVersion>
     */
    public function deLaPagina(Pagina $pagina): Collection;

    /** La versión de esa página con ese uuid, o `null` si no es de ella. */
    public function deLaPaginaPorUuid(Pagina $pagina, string $uuid): ?PaginaVersion;

    /** Devuelve la versión con su página, su idioma y su estado cargados. */
    public function conRelaciones(PaginaVersion $version): PaginaVersion;

    /**
     * @param  array<string, mixed>  $campos  Columnas de `cms.pagina_version`.
     */
    public function crear(array $campos): PaginaVersion;

    /**
     * @param  array<string, mixed>  $campos  Solo las columnas que cambian.
     */
    public function actualizar(PaginaVersion $version, array $campos): PaginaVersion;

    /** Número que le toca a la siguiente versión de esa página en ese idioma (empieza en 1). */
    public function siguienteNumero(int $paginaId, int $idiomaId): int;

    /** El idioma activo con ese código, o `null`. */
    public function idiomaActivoPorCodigo(string $codigo): ?Idioma;

    /** El estado con ese código, o `null` si no existe. */
    public function estadoPorCodigo(string $codigo): ?EstadoContenido;

    /**
     * Quién puede dar el paso de un estado a otro: una fila por rol autorizado. Vacío si el paso no existe.
     *
     * @return list<array{rol: string, requiere_motivo: bool, es_publicacion: bool}>
     */
    public function reglasDeTransicion(int $origenId, int $destinoId): array;

    /**
     * Los pasos posibles desde un estado, con el rol que exige cada uno.
     *
     * @return list<array{destino: string, rol: string}>
     */
    public function transicionesDesde(int $origenId): array;

    /**
     * Roles editoriales que el usuario tiene sobre la página, por permisos de sección en ella o en cualquiera de sus
     * ancestros.
     *
     * @return list<string> Códigos de `cms.rol_editorial`.
     */
    public function rolesEditoriales(int $usuarioId, Pagina $pagina): array;

    /** La versión publicada de la página en ese idioma, o `null` si no hay. */
    public function publicadaDe(int $paginaId, int $idiomaId): ?PaginaVersion;

    /**
     * Versiones programadas cuya hora de publicación ya llegó, las más antiguas primero.
     *
     * @return Collection<int, PaginaVersion>
     */
    public function programadasVencidas(): Collection;
}
