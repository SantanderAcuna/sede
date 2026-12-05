<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\DTOs\Cms\EntradaDeTransicion;
use App\Exceptions\Cms\VersionNoEditable;
use App\Models\Cms\Pagina;
use App\Models\Cms\PaginaVersion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Casos de uso del flujo editorial de una página: versiones, estados y publicación.
 *
 * El flujo tiene siete estados y los pasos permitidos están en la base de datos. Aquí se decide quién puede darlos:
 * el rol editorial que el usuario tiene en la sección de la página (el rol `admin` los tiene todos, D-35).
 */
interface VersionPaginaServiceInterface
{
    /**
     * @return Collection<int, PaginaVersion>
     */
    public function listar(Pagina $pagina): Collection;

    /** La versión con lo que {@see transicionesDisponibles()} permite a ese usuario. */
    public function detalle(PaginaVersion $version, User $usuario): PaginaVersion;

    /**
     * Abre una versión nueva en borrador.
     *
     * @param  array<string, mixed>  $campos  `idioma`, `titulo` y, opcionalmente, resumen, SEO y motivo del cambio.
     *
     * @throws AuthorizationException Si el usuario no es editor de la sección.
     * @throws ValidationException Si el idioma no existe o no está activo.
     */
    public function crear(Pagina $pagina, array $campos, User $usuario): PaginaVersion;

    /**
     * Edita una versión en borrador.
     *
     * @param  array<string, mixed>  $campos  Solo lo que cambia.
     *
     * @throws AuthorizationException Si el usuario no es editor de la sección.
     * @throws VersionNoEditable Si la versión ya salió del borrador.
     */
    public function actualizar(PaginaVersion $version, array $campos, User $usuario): PaginaVersion;

    /**
     * Cambia el estado de la versión.
     *
     * Al publicar, la versión que estaba publicada en ese idioma pasa a retirada en la misma operación.
     *
     * @throws AuthorizationException Si el usuario no tiene el rol que exige ese paso en la sección.
     * @throws ValidationException Si el paso no existe, falta el motivo o la fecha programada no es futura.
     */
    public function transicionar(PaginaVersion $version, EntradaDeTransicion $entrada, User $usuario): PaginaVersion;

    /**
     * Estados a los que ese usuario puede llevar la versión.
     *
     * @return list<string> Códigos de estado.
     */
    public function transicionesDisponibles(PaginaVersion $version, User $usuario): array;

    /**
     * Publica las versiones programadas cuya hora ya llegó. Lo ejecuta el planificador.
     *
     * @return int Versiones publicadas.
     */
    public function publicarProgramadas(): int;
}
