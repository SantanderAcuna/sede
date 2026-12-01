<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarMenuRequest;
use App\Http\Requests\ListarCatalogoPublicoRequest;
use App\Http\Requests\RetirarCatalogoRequest;
use App\Http\Resources\MenuPanelResource;
use App\Models\Menu;
use App\Services\PanelMenuService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Menú del sitio desde el panel: lista, alta, edición y retiro lógico.
 *
 * @tags Panel · Menús
 */
final class PanelMenuController extends Controller
{
    public function __construct(private readonly PanelMenuService $menus) {}

    /**
     * @operationId panelListarMenus
     */
    public function index(ListarCatalogoPublicoRequest $peticion): JsonResponse
    {
        Gate::authorize('viewAny', Menu::class);
        $pagina = $this->menus->listar([
            'ambito' => (string) $peticion->query('ambito', ''),
            'ubicacion' => (string) $peticion->query('ubicacion', ''),
            'q' => (string) $peticion->query('q', ''),
        ], (int) $peticion->query('per_page', 50));

        return ApiResponse::coleccion(MenuPanelResource::collection($pagina), $pagina);
    }

    /**
     * @operationId panelCrearMenu
     */
    public function store(GuardarMenuRequest $peticion): JsonResponse
    {
        Gate::authorize('create', Menu::class);
        $menu = $this->menus->crear($peticion->validated());

        return ApiResponse::created(new MenuPanelResource($menu), 'Ítem de menú creado.');
    }

    /**
     * @operationId panelActualizarMenu
     */
    public function update(GuardarMenuRequest $peticion, Menu $menu): JsonResponse
    {
        Gate::authorize('update', $menu);
        $actualizado = $this->menus->actualizar($menu, $peticion->validated());

        return ApiResponse::ok(new MenuPanelResource($actualizado), 'Ítem de menú actualizado.');
    }

    /**
     * @operationId panelRetirarMenu
     */
    public function destroy(RetirarCatalogoRequest $peticion, Menu $menu): JsonResponse
    {
        Gate::authorize('delete', $menu);
        $retirado = $this->menus->retirar($menu, $peticion->validated('motivo_retiro'));

        return ApiResponse::ok(new MenuPanelResource($retirado), 'Ítem de menú retirado.');
    }
}
