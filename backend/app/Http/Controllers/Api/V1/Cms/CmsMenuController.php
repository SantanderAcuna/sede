<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Cms;

use App\Contracts\Services\Cms\MenuCmsServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\GuardarItemMenuRequest;
use App\Http\Requests\Cms\GuardarMenuCmsRequest;
use App\Http\Resources\Cms\ItemMenuResource;
use App\Http\Resources\Cms\MenuCmsResource;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Sitio;
use App\Models\User;
use App\Support\Acceso\Huella;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Menús de un sitio y sus ítems anidados: cabecera, lateral, pie y mapa del sitio.
 *
 * Permisos del módulo `menus`: `ver`, `crear` (menús e ítems nuevos), `editar` y `eliminar` (retirar un ítem: lo publicado no se borra).
 *
 * @tags Panel · CMS
 */
final class CmsMenuController extends Controller
{
    public function __construct(private readonly MenuCmsServiceInterface $menus) {}

    public function index(Sitio $sitio): JsonResponse
    {
        return ApiResponse::ok(MenuCmsResource::collection($this->menus->listar($sitio)));
    }

    public function show(Menu $menu): JsonResponse
    {
        return ApiResponse::ok(new MenuCmsResource($this->menus->detalle($menu)));
    }

    public function store(GuardarMenuCmsRequest $peticion, Sitio $sitio): JsonResponse
    {
        $menu = $this->menus->crear($sitio, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('menu_creado', 'menus', $menu->id, ['clave' => $menu->clave, 'ubicacion' => $menu->ubicacion->codigo]);

        return ApiResponse::created(new MenuCmsResource($menu), 'Menú creado.');
    }

    public function update(GuardarMenuCmsRequest $peticion, Menu $menu): JsonResponse
    {
        $actualizado = $this->menus->actualizar($menu, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('menu_actualizado', 'menus', $actualizado->id, ['campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok(new MenuCmsResource($actualizado), 'Menú actualizado.');
    }

    public function storeItem(GuardarItemMenuRequest $peticion, Menu $menu): JsonResponse
    {
        $item = $this->menus->agregarItem($menu, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('menu_item_creado', 'menus', $menu->id, ['item' => $item->uuid, 'etiqueta' => $item->etiqueta]);

        return ApiResponse::created(new ItemMenuResource($item), 'Ítem agregado.');
    }

    public function updateItem(GuardarItemMenuRequest $peticion, MenuItem $item): JsonResponse
    {
        $actualizado = $this->menus->actualizarItem($item, $peticion->validated(), $this->usuario($peticion));
        Huella::deSesion('menu_item_actualizado', 'menus', $actualizado->menu_id, ['item' => $actualizado->uuid, 'campos' => array_keys($peticion->validated())]);

        return ApiResponse::ok(new ItemMenuResource($actualizado), 'Ítem actualizado.');
    }

    public function destroyItem(Request $peticion, MenuItem $item): JsonResponse
    {
        $retirado = $this->menus->retirarItem($item, $this->usuario($peticion));
        Huella::deSesion('menu_item_retirado', 'menus', $retirado->menu_id, ['item' => $retirado->uuid, 'etiqueta' => $retirado->etiqueta]);

        return ApiResponse::ok(null, 'Ítem retirado del menú.');
    }

    private function usuario(Request $peticion): User
    {
        /** @var User $usuario Las rutas exigen sesión. */
        $usuario = $peticion->user();

        return $usuario;
    }
}
