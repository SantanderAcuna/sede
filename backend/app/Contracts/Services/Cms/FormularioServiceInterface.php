<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\Models\Cms\Formulario;
use App\Models\Cms\FormularioCampo;
use App\Models\Cms\Sitio;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Formularios de un sitio y sus campos.
 *
 * Una implementación garantiza lo que el sitio público exige para dibujar y enviar el formulario: una acción propia del
 * sitio, método `POST`, campos con nombre técnico único y válido, patrones de validación seguros y opciones para los campos
 * de selección. Los errores de datos se informan con `ValidationException`, ligados al campo.
 */
interface FormularioServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, Formulario>
     */
    public function listar(Sitio $sitio, ?string $texto, ?bool $activo, int $porPagina): LengthAwarePaginator;

    /** El formulario con sus campos y opciones. */
    public function detalle(Formulario $formulario): Formulario;

    /**
     * @param  array<string, mixed>  $datos  `clave`, `nombre`, `accion`, `mensaje_exito`, `mensaje_error` y `activo`.
     *
     * @throws ValidationException Si la clave ya existe en el sitio.
     */
    public function crear(Sitio $sitio, array $datos, User $usuario): Formulario;

    /**
     * @param  array<string, mixed>  $datos  Solo lo que cambia; la clave no cambia.
     */
    public function actualizar(Formulario $formulario, array $datos, User $usuario): Formulario;

    /**
     * @param  array<string, mixed>  $datos  `tipo`, `nombre`, `etiqueta`, `ayuda`, `requerido`, `patron_validacion`, `mensaje_error`, `valor_defecto` y `opciones`.
     *
     * @throws ValidationException Si el tipo no existe, el nombre se repite, el patrón no es seguro o faltan o sobran opciones.
     */
    public function agregarCampo(Formulario $formulario, array $datos): FormularioCampo;

    /**
     * Cambia solo lo que llega, comprobando el resultado completo del campo.
     *
     * @param  array<string, mixed>  $datos
     *
     * @throws ValidationException Con las mismas reglas de `agregarCampo`.
     */
    public function actualizarCampo(Formulario $formulario, FormularioCampo $campo, array $datos): FormularioCampo;

    public function eliminarCampo(FormularioCampo $campo): void;

    /**
     * @param  list<int>  $ids  Todos los campos del formulario, en el orden nuevo.
     *
     * @throws ValidationException Si faltan, sobran o se repiten campos.
     */
    public function ordenarCampos(Formulario $formulario, array $ids): void;
}
