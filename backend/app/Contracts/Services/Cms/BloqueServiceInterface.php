<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\DTOs\Cms\EntradaDeBloque;
use App\Exceptions\Cms\VersionNoEditable;
use App\Models\Cms\Bloque;
use App\Models\Cms\PaginaVersion;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Casos de uso de los bloques de una versión de página.
 *
 * Un bloque solo se crea, cambia, mueve o elimina mientras su versión está en borrador y por quien es editor de la
 * sección de la página; una versión que ya salió del borrador es la que alguien aprobó y no se toca. Cada bloque se
 * entrega como `{uuid, type, tipo, region, orden, visible, clase_css, ancla, contenido}`, con el contenido en la misma
 * forma en que se recibe.
 */
interface BloqueServiceInterface
{
    /**
     * @return list<array<string, mixed>> Los bloques de la versión, por región y orden.
     */
    public function listar(PaginaVersion $version): array;

    /**
     * @return array<string, mixed>
     *
     * @throws AuthorizationException Si el usuario no es editor de la sección.
     * @throws VersionNoEditable Si la versión ya salió del borrador.
     * @throws ValidationException Si el tipo o la región no existen, una referencia no es del sitio o se rompe una regla de accesibilidad.
     */
    public function crear(PaginaVersion $version, EntradaDeBloque $entrada, User $usuario): array;

    /**
     * @param  array<string, mixed>  $campos  Solo lo que cambia: `region`, `orden`, `visible`, `clase_css`, `ancla` y `contenido` (que sustituye al anterior).
     * @return array<string, mixed>
     *
     * @throws AuthorizationException
     * @throws VersionNoEditable
     * @throws ValidationException
     */
    public function actualizar(Bloque $bloque, array $campos, User $usuario): array;

    /**
     * @throws AuthorizationException
     * @throws VersionNoEditable
     */
    public function eliminar(Bloque $bloque, User $usuario): void;

    /**
     * Fija el orden de los bloques de una región.
     *
     * @param  string  $region  Código de la región.
     * @param  list<string>  $uuids  Todos los bloques de esa región, en el orden en que deben quedar.
     * @return list<array<string, mixed>> Los bloques de la versión ya ordenados.
     *
     * @throws AuthorizationException
     * @throws VersionNoEditable
     * @throws ValidationException Si la lista no es exactamente la de los bloques de la región.
     */
    public function ordenar(PaginaVersion $version, string $region, array $uuids, User $usuario): array;

    /**
     * Copia todos los bloques de una versión a otra que está en borrador; es lo que hace al abrir una versión a partir de otra.
     *
     * No comprueba el rol: lo hace quien abre la versión destino.
     *
     * @throws VersionNoEditable Si el destino no está en borrador.
     */
    public function copiar(PaginaVersion $origen, PaginaVersion $destino, ?int $usuarioId): void;

    /**
     * Catálogos para el editor de bloques.
     *
     * @return array{tipos_bloque: list<array{codigo: string, nombre: string}>, regiones: list<array{codigo: string, nombre: string}>, tipos_aviso: list<array{codigo: string, nombre: string}>, tipos_enlace: list<array{codigo: string, nombre: string}>, categorias_noticia: list<array{codigo: string, nombre: string}>, tipos_pagina: list<array{codigo: string, nombre: string}>}
     */
    public function catalogos(): array;
}
