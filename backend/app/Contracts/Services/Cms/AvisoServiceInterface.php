<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\Models\Cms\Aviso;
use App\Models\Cms\Sitio;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * Avisos de un sitio: alta, edición, retiro y reactivación.
 *
 * Una implementación no borra avisos: retirarlos conserva el mensaje y el motivo. Los errores de datos se informan con
 * `ValidationException` para que lleguen al panel junto a su campo.
 */
interface AvisoServiceInterface
{
    /**
     * @param  string|null  $estado  `vigente`, `programado`, `vencido`, `oculto` o `retirado`; `null` trae todos.
     * @return LengthAwarePaginator<int, Aviso>
     */
    public function listar(Sitio $sitio, ?string $estado, int $porPagina): LengthAwarePaginator;

    public function detalle(Aviso $aviso): Aviso;

    /**
     * @param  array<string, mixed>  $campos  Los datos validados del aviso; `tipo` es el código del tipo de aviso.
     *
     * @throws ValidationException Si el tipo de aviso no existe.
     */
    public function crear(Sitio $sitio, array $campos, User $usuario): Aviso;

    /**
     * Cambia solo lo que llega; un aviso retirado no se edita: hay que reactivarlo primero.
     *
     * @param  array<string, mixed>  $campos
     *
     * @throws ValidationException Si el tipo no existe o el aviso está retirado.
     */
    public function actualizar(Aviso $aviso, array $campos, User $usuario): Aviso;

    /**
     * Retira el aviso del sitio, con el motivo.
     *
     * @throws ValidationException Si el aviso ya estaba retirado.
     */
    public function retirar(Aviso $aviso, string $motivo, User $usuario): Aviso;

    /**
     * Vuelve a poner un aviso retirado; recupera su visibilidad anterior.
     *
     * @throws ValidationException Si el aviso no estaba retirado.
     */
    public function reactivar(Aviso $aviso, User $usuario): Aviso;
}
