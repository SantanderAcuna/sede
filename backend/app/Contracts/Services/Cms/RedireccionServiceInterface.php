<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\Models\Cms\Redireccion;
use App\Models\Cms\Sitio;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Redirecciones de un sitio: alta, edición y baja.
 *
 * Una implementación garantiza que una redirección no apunte a sí misma ni cierre un ciclo con otras, que un origen no se
 * repita en el sitio y que una 410 (contenido eliminado) no lleve destino. Los errores de datos se informan con
 * `ValidationException`, ligados al campo, para que lleguen al panel junto a él.
 */
interface RedireccionServiceInterface
{
    /**
     * @return LengthAwarePaginator<int, Redireccion>
     */
    public function listar(Sitio $sitio, ?string $texto, ?string $tipo, ?bool $activa, int $porPagina): LengthAwarePaginator;

    public function detalle(Redireccion $redireccion): Redireccion;

    /**
     * @param  array<string, mixed>  $campos  Los datos validados: `tipo` (código), `origen`, `destino` y `es_activa`.
     *
     * @throws ValidationException Si el tipo no existe, falta el destino, el origen ya existe o se forma un ciclo.
     */
    public function crear(Sitio $sitio, array $campos, User $usuario): Redireccion;

    /**
     * Cambia solo lo que llega, comprobando el resultado completo (no solo los campos enviados).
     *
     * @param  array<string, mixed>  $campos
     *
     * @throws ValidationException Si el resultado violaría alguna de las reglas de `crear`.
     */
    public function actualizar(Redireccion $redireccion, array $campos, User $usuario): Redireccion;

    public function eliminar(Redireccion $redireccion): void;
}
