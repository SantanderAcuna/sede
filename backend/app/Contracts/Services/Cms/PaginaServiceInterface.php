<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\Models\Cms\Idioma;
use App\Models\Cms\Pagina;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoPagina;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Casos de uso del árbol de páginas.
 *
 * La base de datos impone el árbol (sin ciclos, máximo 8 niveles, una portada, clave única por sitio); este contrato
 * traduce esos rechazos en errores de validación para quien edita.
 */
interface PaginaServiceInterface
{
    /**
     * Catálogos que necesita el formulario de páginas.
     *
     * @return array{tipos_pagina: Collection<int, TipoPagina>, idiomas: Collection<int, Idioma>}
     */
    public function catalogos(): array;

    /**
     * Las páginas de un sitio en su orden, con tipo, padre y rutas.
     *
     * @return Collection<int, Pagina>
     */
    public function listar(Sitio $sitio): Collection;

    /** La página con su tipo, su padre y sus rutas cargados. */
    public function detalle(Pagina $pagina): Pagina;

    /**
     * Crea una página en el sitio.
     *
     * @param  array{tipo: string, clave: string, padre_uuid?: string|null, es_inicio?: bool, orden?: int, requiere_autenticacion?: bool, visible_mapa_sitio?: bool, activa?: bool}  $campos  Campos validados.
     * @param  int|null  $usuarioId  Quien crea, para la autoría.
     *
     * @throws ValidationException Si el tipo o el padre no existen, o la base rechaza el árbol.
     */
    public function crear(Sitio $sitio, array $campos, ?int $usuarioId): Pagina;

    /**
     * Edita o mueve la página; solo cambian las claves presentes.
     *
     * @param  array<string, mixed>  $campos  Subconjunto de las claves de `crear`.
     * @param  int|null  $usuarioId  Quien edita.
     *
     * @throws ValidationException Si el tipo o el padre no existen, o la base rechaza el árbol.
     */
    public function actualizar(Pagina $pagina, array $campos, ?int $usuarioId): Pagina;
}
