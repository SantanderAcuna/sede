<?php

declare(strict_types=1);

namespace App\Contracts\Repositories\Cms;

use App\Models\Cms\Formulario;
use App\Models\Cms\FormularioCampo;
use App\Models\Cms\Sitio;
use App\Models\Cms\TipoCampo;
use Illuminate\Pagination\LengthAwarePaginator;

/** Acceso a los formularios de un sitio, sus campos y las opciones de cada campo. */
interface FormularioRepositoryInterface
{
    /**
     * Los formularios del sitio por nombre, cada uno con la cantidad de campos.
     *
     * @param  bool|null  $activo  `true` solo los activos, `false` solo los desactivados, `null` todos.
     * @return LengthAwarePaginator<int, Formulario>
     */
    public function deSitio(Sitio $sitio, ?string $texto, ?bool $activo, int $porPagina): LengthAwarePaginator;

    /** Devuelve el formulario con sus campos, el tipo y las opciones de cada uno. */
    public function conCampos(Formulario $formulario): Formulario;

    /** El formulario del sitio con esa clave (activo o no), o `null`. */
    public function deSitioPorClave(int $sitioId, string $clave): ?Formulario;

    /** El tipo de campo activo con ese código, o `null` si no existe. */
    public function tipoDeCampoPorCodigo(string $codigo): ?TipoCampo;

    /**
     * @param  array<string, mixed>  $campos  Columnas de `cms.formulario`.
     */
    public function crear(array $campos): Formulario;

    /**
     * @param  array<string, mixed>  $campos  Solo las columnas que cambian.
     */
    public function actualizar(Formulario $formulario, array $campos): Formulario;

    /** El campo de ese formulario con ese nombre técnico, o `null`. */
    public function campoPorNombre(Formulario $formulario, string $nombre): ?FormularioCampo;

    /** El orden que corresponde a un campo nuevo: uno más que el mayor actual. */
    public function siguienteOrden(Formulario $formulario): int;

    /**
     * Crea el campo con sus opciones, todo o nada.
     *
     * @param  array<string, mixed>  $campo  Columnas de `cms.formulario_campo`.
     * @param  list<array{valor: string, etiqueta: string}>  $opciones
     */
    public function crearCampo(array $campo, array $opciones): FormularioCampo;

    /**
     * Cambia el campo; si llegan `$opciones` reemplaza todas las anteriores, todo o nada.
     *
     * @param  array<string, mixed>  $cambios  Solo las columnas que cambian.
     * @param  list<array{valor: string, etiqueta: string}>|null  $opciones  `null` deja las opciones como están.
     */
    public function actualizarCampo(FormularioCampo $campo, array $cambios, ?array $opciones): FormularioCampo;

    public function eliminarCampo(FormularioCampo $campo): void;

    /**
     * Fija el orden de los campos según la lista de ids.
     *
     * @param  list<int>  $ids  Todos los ids de los campos del formulario, en el orden nuevo.
     */
    public function ordenarCampos(Formulario $formulario, array $ids): void;
}
