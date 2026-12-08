<?php

declare(strict_types=1);

namespace App\Contracts\Services\Cms;

use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Sitio;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Reglas de los menús del CMS: ubicación válida, profundidad, posiciones únicas y destino de cada ítem. */
interface MenuCmsServiceInterface
{
    /** @return Collection<int, Menu> */
    public function listar(Sitio $sitio): Collection;

    public function detalle(Menu $menu): Menu;

    /**
     * @param  array<string, mixed>  $campos  Campos validados del menú; `ubicacion` es el código de la ubicación.
     *
     * @throws ValidationException Si la ubicación no existe o la clave ya está en uso en el sitio.
     */
    public function crear(Sitio $sitio, array $campos, User $usuario): Menu;

    /**
     * @param  array<string, mixed>  $campos
     *
     * @throws ValidationException Si la clave está en uso o la nueva profundidad máxima deja ítems fuera.
     */
    public function actualizar(Menu $menu, array $campos, User $usuario): Menu;

    /**
     * @param  array<string, mixed>  $campos  `padre_uuid` y `pagina_uuid` son uuid del mismo menú y del mismo sitio.
     *
     * @throws ValidationException Si el padre, la página o la posición no son válidos o se supera la profundidad.
     */
    public function agregarItem(Menu $menu, array $campos, User $usuario): MenuItem;

    /**
     * @param  array<string, mixed>  $campos
     *
     * @throws ValidationException Si mover el ítem crea un ciclo, supera la profundidad o choca con otra posición.
     */
    public function actualizarItem(MenuItem $item, array $campos, User $usuario): MenuItem;

    /**
     * Retira el ítem del menú: deja de publicarse pero queda su constancia, porque lo publicado no se borra.
     *
     * @throws ValidationException Si el ítem ya estaba retirado o tiene hijos sin retirar.
     */
    public function retirarItem(MenuItem $item, User $usuario): MenuItem;
}
